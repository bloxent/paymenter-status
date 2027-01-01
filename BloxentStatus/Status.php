<?php

namespace Paymenter\Extensions\Others\BloxentStatus;

use App\Helpers\NotificationHelper;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Paymenter\Extensions\Others\BloxentStatus\Models\Event;
use Paymenter\Extensions\Others\BloxentStatus\Models\Part;

/** What the page says, and whom it concerns. */
class Status
{
    /** From good to bad. */
    public const array RANK = ['up' => 0, 'unknown' => 1, 'work' => 2, 'slow' => 3, 'down' => 4];

    /** @return Collection<int, Event> what goes on now, the worst first */
    public static function open(): Collection
    {
        return Event::open()->with(['parts', 'updates'])->get()->sortByDesc(fn (Event $one): array => [self::RANK[self::level($one)], $one->starts_at])->values();
    }

    public static function level(Event $event): string
    {
        return $event->kind === 'work' ? 'work' : ($event->state === 'watching' ? 'up' : $event->level);
    }

    /** @param Collection<int, Event> $open */
    public static function part(Part $part, Collection $open): string
    {
        $about = $open->filter(fn (Event $one): bool => $one->parts->contains('id', $part->id));
        // While work goes on, a port that does not answer is the work.
        $seen = $about->contains('kind', 'work') ? 'work' : $part->seen();

        return $about->map(fn (Event $one): string => self::level($one))->push($seen)->sortByDesc(fn (string $one): int => self::RANK[$one])->first();
    }

    /** @param Collection<int, Part> $parts */
    public static function whole(Collection $parts, Collection $open): string
    {
        return $parts->map(fn (Part $part): string => self::part($part, $open))->merge($open->map(fn (Event $one): string => self::level($one)))->sortByDesc(fn (string $one): int => self::RANK[$one])->first() ?? 'up';
    }

    /**
     * The last days of every part, in percent. Null: nobody looked, or it was not there yet.
     *
     * @param Collection<int, Part> $parts
     * @return array<int, array{days: array<string, ?float>, all: ?float}>
     */
    public static function past(Collection $parts, int $days = 90): array
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $looks = Models\Day::whereIn('part_id', $parts->pluck('id'))->where('day', '>=', $from->toDateString())->get()->groupBy('part_id');
        $events = Event::where(['kind' => 'problem', 'level' => 'down'])->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $from))->with('parts')->get();

        return $parts->mapWithKeys(function (Part $part) use ($looks, $events, $from, $days): array {
            $mine = ($looks[$part->id] ?? collect())->keyBy(fn ($one): string => Carbon::parse($one->day)->toDateString());
            $bad = $events->filter(fn (Event $one): bool => $one->parts->contains('id', $part->id));
            $out = $weights = [];
            for ($i = 0; $i < $days; $i++) {
                $day = $from->copy()->addDays($i);
                $key = $day->toDateString();
                if ($part->kind !== 'hand') {
                    $one = $mine[$key] ?? null;
                    [$out[$key], $weights[$key]] = [$one?->checks ? $one->up / $one->checks * 100 : null, (int) $one?->checks];
                    continue;
                }
                $start = $day->max($part->created_at);
                $end = $day->copy()->endOfDay()->min(now());
                $long = $start->lt($end) ? $start->diffInMinutes($end) : 0;
                $gone = $long ? self::minutes($bad, $start, $end) : 0;
                [$out[$key], $weights[$key]] = [$long ? max(0, 100 - $gone / $long * 100) : null, $long];
            }
            $sum = array_sum($weights);

            return [$part->id => ['days' => $out, 'all' => $sum ? min(100.0, round(collect($out)->map(fn (?float $one, string $key): float => ($one ?? 0) * $weights[$key])->sum() / $sum, 6)) : null]];
        })->all();
    }

    /**
     * How fast a part answered. The last hours one by one, the last months day by day.
     *
     * @return array{points: list<array{0: int, 1: ?float}>, usual: ?int, top: ?int}
     */
    public static function speed(Part $part, int $days): array
    {
        $long = $days > 31;
        $from = $long ? now()->subDays($days - 1)->startOfDay() : now()->subDays($days)->startOfHour()->addHour();
        $rows = $long ? $part->days()->where('day', '>=', $from->toDateString())->get() : $part->hours()->where('hour', '>=', $from)->get();
        $by = $rows->keyBy(fn ($one): int => Carbon::parse($long ? $one->day : $one->hour)->getTimestamp());
        $points = [];
        for ($at = $from->copy(); $at->lte(now()); $long ? $at->addDay() : $at->addHour()) {
            $one = $by[$at->getTimestamp()] ?? null;
            // A time without an answer is a gap, not a zero.
            $points[] = [$at->getTimestamp(), $one?->up ? round($one->ms / $one->up, 1) : null];
        }
        $up = $rows->sum('up');

        return ['points' => $points, 'usual' => $up ? (int) round($rows->sum('ms') / $up) : null, 'top' => $long ? null : ($rows->max('top') ?: null)];
    }

    /** Two problems at the same time are not twice as long. */
    private static function minutes(Collection $events, Carbon $start, Carbon $end): float
    {
        [$sum, $till] = [0.0, $start->copy()];
        foreach ($events->sortBy('starts_at') as $one) {
            $from = $one->starts_at->max($till);
            $to = ($one->ends_at ?? now())->min($end);
            if ($from->lt($to)) {
                $sum += $from->diffInMinutes($to);
                $till = $to->copy();
            }
        }

        return $sum;
    }

    /** Never rounded up: 99.99 is not everything. */
    public static function percent(?float $one): ?string
    {
        return $one === null ? null : rtrim(rtrim(number_format(floor($one * 100 + 1e-7) / 100, 2, '.', ''), '0'), '.');
    }

    /** @return Collection<int, Service> services of this person on parts of this event. An event without parts concerns everybody. */
    public static function services(User $user, Event $event): Collection
    {
        return Service::where('user_id', $user->id)->whereIn('status', [Service::STATUS_ACTIVE, Service::STATUS_SUSPENDED])->when($event->parts->isNotEmpty(), fn ($query) => $query->whereIn('product_id', self::products($event)))->with('product')->get();
    }

    /** @return list<int> */
    private static function products(Event $event): array
    {
        return $event->parts->flatMap(fn (Part $part): array => $part->products ?? [])->map(intval(...))->unique()->values()->all();
    }

    public static function concerned(Event $event): Collection
    {
        return User::whereIn('id', Service::where('status', Service::STATUS_ACTIVE)->when($event->parts->isNotEmpty(), fn ($query) => $query->whereIn('product_id', self::products($event)))->select('user_id'))->pluck('id');
    }

    public static function say(Event $event, ?string $state, string $text): void
    {
        $event->updates()->create(['state' => $event->kind === 'work' ? null : $state, 'text' => trim($text)]);
        if ($event->kind !== 'work' && $state) {
            $event->update(['state' => $state, 'ends_at' => $state === 'solved' ? ($event->ends_at ?? now()) : null]);
        }
    }

    /** A letter to everybody who has something there. Once for each state. */
    public static function tell(Event $event): int
    {
        $state = $event->now();
        if (! Event::whereKey($event->id)->where(fn ($query) => $query->whereNull('told')->orWhere('told', '!=', $state))->update(['told' => $state])) {
            return 0;
        }
        $text = $event->updates()->first()?->text ?? ($event->kind === 'work' ? $event->starts_at->isoFormat('LLL').($event->ends_at ? ' - '.$event->ends_at->isoFormat('LLL') : '') : (Event::STATES[$state] ?? ''));
        $sent = 0;
        foreach (self::concerned($event)->chunk(100) as $some) {
            foreach (User::whereIn('id', $some)->get() as $user) {
                NotificationHelper::sendNotification('bxstatus_concerned', ['title' => $event->said(), 'text' => $text, 'services' => self::services($user, $event)->map(fn (Service $one): string => $one->label)->join(', ')], $user);
                $sent++;
            }
        }

        return $sent;
    }

    /** What is closed at this moment: nothing, orders or all. */
    public static function closed(): ?Event
    {
        return once(fn (): ?Event => Event::open()->where('closes', '!=', 'nothing')->with('updates')->get()->sortByDesc(fn (Event $one): int => $one->closes === 'all' ? 1 : 0)->first());
    }
}
