<?php

namespace Paymenter\Extensions\Others\BloxentStatus;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Paymenter\Extensions\Others\BloxentStatus\Models\Day;
use Paymenter\Extensions\Others\BloxentStatus\Models\Event;
use Paymenter\Extensions\Others\BloxentStatus\Models\Hour;
use Paymenter\Extensions\Others\BloxentStatus\Models\Part;

/** Looks at every part once a minute, all at the same time. */
class Probe
{
    private const int SECONDS = 8;

    /** Names and certificates go one after the other. What does not fit into these seconds comes first the next time. */
    private const int PATIENCE = 20;

    public static function run(): int
    {
        $parts = Part::where('is_on', true)->where('kind', '!=', 'hand')->where(fn ($query) => $query->whereNotNull('target')->orWhere('kind', 'beat'))->orderBy('checked_at')->get()->filter(fn (Part $part): bool => $part->isDue());

        return self::look($parts);
    }

    /** @param Collection<int, Part> $parts */
    public static function look(Collection $parts): int
    {
        $seen = self::web($parts->where('kind', 'http')) + self::ports($parts->where('kind', 'tcp')) + self::pings($parts->where('kind', 'ping')) + self::beats($parts->where('kind', 'beat'))
            + self::slow($parts->whereIn('kind', ['dns', 'cert']));
        foreach ($parts as $part) {
            isset($seen[$part->id]) && self::note($part, ...$seen[$part->id]);
        }

        return count($seen);
    }

    private static function pings(Collection $parts): array
    {
        if ($parts->isEmpty()) {
            return [];
        }
        if (! Ping::may()) {
            // This says nothing about the machines: nobody is called broken because of it.
            $parts->each(fn (Part $part) => $part->update(['said' => 'This shop may not ping. Take a port instead']));

            return [];
        }

        return Ping::ask($parts->pluck('target', 'id')->all());
    }

    /** Silence before the first call means that nobody has set it up yet. */
    private static function beats(Collection $parts): array
    {
        return $parts->filter(fn (Part $part): bool => $part->beat_at !== null)->mapWithKeys(fn (Part $part): array => [$part->id => match (true) {
            $part->record === 'fail' => [false, null, 'The program says that it failed'],
            $part->isLate() => [false, null, 'No signal since '.$part->beat_at->isoFormat('LLL')],
            default => [true, null, null],
        }])->all();
    }

    private static function slow(Collection $parts): array
    {
        $out = [];
        $start = hrtime(true);
        foreach ($parts as $part) {
            if ((hrtime(true) - $start) / 1e9 > self::PATIENCE) {
                break;
            }
            $out[$part->id] = $part->kind === 'dns' ? Names::name($part) : Names::certificate($part);
        }

        return $out;
    }

    /** @return array<int, array{bool, ?int, ?string}> part => works, milliseconds, what went wrong */
    private static function web(Collection $parts): array
    {
        $out = [];
        foreach ($parts->chunk(20) as $some) {
            $times = [];
            $said = Http::pool(fn (Pool $pool): array => $some->map(fn (Part $part) => $pool->as((string) $part->id)->withUserAgent('Bloxent Status')->connectTimeout(5)->timeout(self::SECONDS)
                ->withOptions(['on_stats' => function ($stats) use (&$times, $part): void {
                    $times[$part->id] = ($times[$part->id] ?? 0) + (int) round($stats->getTransferTime() * 1000);
                }])->get($part->target))->all());
            foreach ($some as $part) {
                $one = $said[(string) $part->id] ?? null;
                $why = match (true) {
                    ! $one instanceof Response => 'No answer',
                    $one->status() >= 400 => 'Answers with '.$one->status(),
                    $part->word && ! str_contains($one->body(), $part->word) => 'Without the words you gave',
                    default => null,
                };
                $out[$part->id] = [$why === null, $times[$part->id] ?? null, $why];
            }
        }

        return $out;
    }

    private static function ports(Collection $parts): array
    {
        $out = $open = [];
        $start = hrtime(true);
        foreach ($parts as $part) {
            $line = @stream_socket_client("tcp://$part->target", $code, $text, 5, STREAM_CLIENT_CONNECT | STREAM_CLIENT_ASYNC_CONNECT);
            $line ? $open[$part->id] = $line : $out[$part->id] = [false, null, 'Not found'];
        }
        while ($open && ($left = 5 - (hrtime(true) - $start) / 1e9) > 0) {
            [$read, $write, $wrong] = [[], $open, []];
            if (! @stream_select($read, $write, $wrong, 0, (int) min(200000, $left * 1e6))) {
                continue;
            }
            foreach ($write as $id => $line) {
                $works = stream_socket_get_name($line, true) !== false;
                $out[$id] = [$works, $works ? (int) round((hrtime(true) - $start) / 1e6) : null, $works ? null : 'Refused'];
                fclose($line);
                unset($open[$id]);
            }
        }
        foreach ($open as $id => $line) {
            fclose($line);
            $out[$id] = [false, null, 'No answer'];
        }

        return $out;
    }

    public static function note(Part $part, bool $works, ?int $ms, ?string $why, ?Carbon $till = null): void
    {
        // Once is a hiccup, twice is a fact.
        $fails = $works ? 0 : $part->fails + 1;
        $state = $works ? ($part->slow_ms && $ms > $part->slow_ms ? 'slow' : 'up') : ($fails >= 2 ? 'down' : $part->state);
        $part->update(['fails' => $fails, 'state' => $state, 'ms' => $works ? $ms : null, 'said' => $why, 'checked_at' => now()] + ($part->kind === 'cert' ? ['valid_to' => $till] : []));
        // Once for each certificate, not once a day.
        if ($works && $why && $till && ! $part->warned_for?->equalTo($till)) {
            $part->update(['warned_for' => $till]);
            Tell::team($part, 'soon', $why);
        }
        // What was announced is no failure.
        if (Event::open()->where('kind', 'work')->whereHas('parts', fn ($query) => $query->whereKey($part->id))->exists()) {
            return;
        }
        $more = ['checks' => DB::raw('checks + 1')] + ($works ? ['up' => DB::raw('up + 1'), 'ms' => DB::raw('ms + '.(int) $ms)] : []);
        Day::whereKey(Day::createOrFirst(['part_id' => $part->id, 'day' => now()->toDateString()])->id)->update($more);
        Hour::whereKey(Hour::createOrFirst(['part_id' => $part->id, 'hour' => now()->startOfHour()])->id)->update($more + ($works && $ms ? ['top' => DB::raw('CASE WHEN top > '.(int) $ms.' THEN top ELSE '.(int) $ms.' END')] : []));

        $open = Event::open()->where(['kind' => 'problem', 'is_auto' => true])->whereHas('parts', fn ($query) => $query->whereKey($part->id));
        if ($state === 'down' && $fails >= 2) {
            // Somebody of the team wrote about it already: that is better than ours.
            if (! Event::open()->where('kind', 'problem')->whereHas('parts', fn ($query) => $query->whereKey($part->id))->exists()) {
                Event::create(['kind' => 'problem', 'is_auto' => true, 'starts_at' => now()->subMinute()])->parts()->attach($part);
                Tell::team($part, 'down', $why);
            }
        } elseif ($works) {
            // One that the team took over by writing is theirs to close.
            $done = $open->whereDoesntHave('updates')->get()->each(fn (Event $one) => $one->update(['state' => 'solved', 'ends_at' => now()]));
            $done->isNotEmpty() && Tell::team($part, 'up');
        }
    }

    public static function tidy(): void
    {
        Day::where('day', '<', now()->subDays(400)->toDateString())->delete();
        Hour::where('hour', '<', now()->subDays(40))->delete();
    }
}
