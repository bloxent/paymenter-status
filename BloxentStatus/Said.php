<?php

namespace Paymenter\Extensions\Others\BloxentStatus;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Paymenter\Extensions\Others\BloxentStatus\Models\Event;
use Paymenter\Extensions\Others\BloxentStatus\Models\Part;

/** The same for programs: what is on the page, and never where a part is looked at. */
class Said
{
    public function json(): JsonResponse
    {
        return response()->json(Cache::remember('bxstatus.json', 20, function (): array {
            $parts = Part::where('is_on', true)->orderBy('sort')->orderBy('id')->get();
            $open = Status::open();
            $past = Status::past($parts);

            return [
                'state' => Status::whole($parts, $open), 'at' => now()->toIso8601String(),
                'parts' => $parts->map(fn (Part $one): array => ['id' => $one->id, 'name' => $one->name, 'group' => $one->group, 'state' => Status::part($one, $open), 'percent' => config('bxstatus.numbers') ? Status::percent($past[$one->id]['all']) : null, 'ms' => config('bxstatus.numbers') && $one->isTimed() ? $one->ms : null, 'url' => route('bxstatus.part', $one)])->all(),
                'events' => $open->merge(Event::ahead()->with(['parts', 'updates'])->orderBy('starts_at')->limit(10)->get())->map(fn (Event $one): array => ['title' => $one->said(), 'kind' => $one->kind, 'state' => $one->now(), 'parts' => $one->parts->pluck('name')->all(), 'starts_at' => $one->starts_at->toIso8601String(), 'ends_at' => $one->ends_at?->toIso8601String(), 'text' => $one->updates->first()?->text])->values()->all(),
            ];
        }), headers: ['Access-Control-Allow-Origin' => '*']);
    }

    /** A small sign for a forum, a wiki or another site. It is always the state of now. */
    public function sign(int $part): Response
    {
        $one = Part::where('is_on', true)->findOrFail($part);
        $is = Status::part($one, Status::open());

        return response(view('bxstatus::sign', ['name' => $one->name, 'says' => __("bxstatus::t.is_$is"), 'dot' => ['up' => '#3fb950', 'work' => '#58a6ff', 'slow' => '#d29922', 'down' => '#f85149'][$is] ?? '#8b949e'])->render(), 200,
            ['Content-Type' => 'image/svg+xml; charset=utf-8', 'Cache-Control' => 'public, max-age=60', 'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'"]);
    }

    public function feed(): Response
    {
        $rows = Event::with(['parts', 'updates'])->latest('updated_at')->limit(30)->get();

        return response(view('bxstatus::feed', ['rows' => $rows])->render(), 200, ['Content-Type' => 'application/atom+xml; charset=utf-8']);
    }
}
