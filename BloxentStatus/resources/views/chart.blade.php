{{-- One line: how fast it answered. $points [[time, ms or null]], $span --}}
@php
    $real = array_filter(array_column($points, 1), fn ($one) => $one !== null);
    $max = max(20, max($real) * 1.15);
    [$from, $to] = [$points[0][0], max(end($points)[0], $points[0][0] + 1)];
    $when = fn (int $at): string => \Illuminate\Support\Carbon::createFromTimestamp($at, config('app.timezone'))->isoFormat(['day' => 'LT', 'week' => 'ddd LT', 'all' => 'LL'][$span] ?? 'LT');
    $x = fn (int $at): float => round(($at - $from) / ($to - $from) * 600, 1);
    $y = fn (float $ms): float => round(156 - $ms / $max * 150, 1);
    $dots = $lines = []; $line = [];
    foreach ([...$points, [0, null]] as [$at, $ms]) {
        if ($ms === null) { if ($line) $lines[] = $line; $line = []; continue; }
        $dots[] = ['x' => $x($at), 'say' => round($ms).' ms', 'at' => $when($at)];
        $line[] = [$x($at), $y($ms)];
    }
@endphp
<figure class="bx-stack is-close" wire:key="chart-{{ $span }}-{{ $to }}" x-data="{ all: {{ \Illuminate\Support\Js::from($dots) }}, on: null, find(e) { const box = this.$refs.plot.getBoundingClientRect(); const x = (e.clientX - box.left) / box.width * 600; this.on = this.all.reduce((a, b) => Math.abs(b.x - x) < Math.abs(a.x - x) ? b : a) } }">
    <figcaption class="bx-row is-apart bx-quiet"><bdi dir="ltr">{{ round($max) }} ms</bdi><strong style="color: var(--color-base)"><bdi dir="ltr" x-text="on ? on.at + ': ' + on.say : ''"></bdi></strong></figcaption>
    <svg x-ref="plot" viewBox="0 0 600 160" preserveAspectRatio="none" role="img" aria-label="{{ __('bxstatus::t.speed') }}: {{ end($dots)['say'] }}" style="width: 100%; height: 10rem; direction: ltr; touch-action: pan-y" x-on:pointermove="find($event)" x-on:pointerleave="on = null">
        @foreach ([6, 81, 156] as $at)<line x1="0" x2="600" y1="{{ $at }}" y2="{{ $at }}" stroke="var(--color-neutral)" stroke-width="1" vector-effect="non-scaling-stroke" />@endforeach
        @foreach ($lines as $one)
            @if (count($one) === 1)<line x1="{{ max(0, $one[0][0] - 1) }}" x2="{{ $one[0][0] + 1 }}" y1="{{ $one[0][1] }}" y2="{{ $one[0][1] }}" stroke="var(--color-primary)" stroke-width="4" vector-effect="non-scaling-stroke" />
            @else<polyline points="{{ implode(' ', array_map(fn (array $two): string => "$two[0],$two[1]", $one)) }}" fill="none" stroke="var(--color-primary)" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke" />@endif
        @endforeach
        <line x-show="on" x-cloak x-bind:x1="on?.x ?? 0" x-bind:x2="on?.x ?? 0" y1="0" y2="160" stroke="var(--color-base)" stroke-width="1" vector-effect="non-scaling-stroke" />
    </svg>
    <div class="bx-row is-apart bx-quiet" style="direction: ltr"><bdi>{{ $when($points[0][0]) }}</bdi><bdi>{{ $when($to) }}</bdi></div>
</figure>
