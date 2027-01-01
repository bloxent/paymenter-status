<?php

namespace Paymenter\Extensions\Others\BloxentStatus;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Paymenter\Extensions\Others\BloxentStatus\Models\Part;

/** A program calls here each time it is done: a backup, a timer, a bot. When it stops calling, it stopped working. */
class Beat
{
    public function __invoke(Request $request, string $token, ?string $how = null): Response
    {
        $part = Part::where(['kind' => 'beat', 'token' => $token])->first();
        abort_if(! $part, 404);
        $news = $how !== $part->record || $part->beat_at === null || $part->fails > 0;
        $part->update(['beat_at' => now(), 'record' => $how]);
        // What is new is on the page at once, the rest comes with the next look.
        $news && $part->is_on && Probe::look(collect([$part]));

        return response("OK\n", 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }
}
