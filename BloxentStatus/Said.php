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
                'parts' => $parts->map(fn (Part $one): array => ['name' => $one->name, 'group' => $one->group, 'state' => Status::part($one, $open), 'percent' => Status::percent($past[$one->id]['all'])])->all(),
                'events' => $open->merge(Event::ahead()->with(['parts', 'updates'])->orderBy('starts_at')->limit(10)->get())->map(fn (Event $one): array => ['title' => $one->said(), 'kind' => $one->kind, 'state' => $one->now(), 'parts' => $one->parts->pluck('name')->all(), 'starts_at' => $one->starts_at->toIso8601String(), 'ends_at' => $one->ends_at?->toIso8601String(), 'text' => $one->updates->first()?->text])->values()->all(),
            ];
        }), headers: ['Access-Control-Allow-Origin' => '*']);
    }

    public function feed(): Response
    {
        $rows = Event::with(['parts', 'updates'])->latest('updated_at')->limit(30)->get();

        return response(view('bxstatus::feed', ['rows' => $rows])->render(), 200, ['Content-Type' => 'application/atom+xml; charset=utf-8']);
    }
}
