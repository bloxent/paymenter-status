{{-- One problem or work, with everything said about it. --}}
<article class="bx-stack" style="gap: .7rem">
    <div class="bx-row is-apart"><h3 class="bx-head">{{ $one->said() }}</h3><span class="bx-state {{ match ($one->now()) { 'solved', 'done' => 'is-good', 'looking', 'found' => $one->level === 'down' ? 'is-bad' : 'is-wait', 'watching' => 'is-wait', default => 'is-work' } }}">{{ __('bxstatus::t.now_'.$one->now()) }}</span></div>
    <p class="bx-quiet">{{ $one->starts_at->isoFormat('LLL') }}@if ($one->ends_at) <span aria-hidden="true">–</span> {{ $one->ends_at->isSameDay($one->starts_at) ? $one->ends_at->isoFormat('LT') : $one->ends_at->isoFormat('LLL') }}@endif @if ($one->parts->isNotEmpty())<br>{{ __('bxstatus::t.about', ['parts' => $one->parts->pluck('name')->join(' · ')]) }}@endif</p>
    @if (! empty($services) && $services->isNotEmpty()) <p class="bx-in">{{ __('bxstatus::t.yours', ['services' => $services->map(fn ($s) => $s->label)->join(' · ')]) }}</p> @endif
    @if ($one->updates->isNotEmpty())
        <ul class="bx-list">@foreach ($one->updates as $said) <li class="bx-stack" style="gap: .2rem"><p style="white-space: pre-line; overflow-wrap: anywhere">{{ $said->text }}</p><p class="bx-quiet">@if ($said->state) {{ __("bxstatus::t.now_$said->state") }} · @endif{{ $said->created_at->isoFormat('LLL') }}</p></li> @endforeach</ul>
    @endif
</article>
