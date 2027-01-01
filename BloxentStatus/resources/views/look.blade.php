@use('Paymenter\Extensions\Others\BloxentStatus\Status')
<div class="bx bx-page" wire:poll.60s.visible>
    @include('bxstatus::kit')
    @include('bxstatus::days')
    <a class="bx-link bx-fit" href="{{ route('bxstatus.page') }}">{{ __('bxstatus::t.back') }}</a>
    <div class="bx-row is-apart"><div class="bx-stack is-close"><h1 class="bx-title">{{ $one->name }}</h1>@if ($one->about) <p class="bx-quiet">{{ $one->about }}</p> @endif</div>@include('bxstatus::dot', ['is' => $now])</div>
    @foreach ($open as $event) <div class="bx-box" wire:key="open-{{ $event->id }}">@include('bxstatus::event', ['one' => $event, 'services' => null])</div> @endforeach
    @if ($numbers)
        <section class="bx-box bx-stack">
            <dl class="bx-facts">
                <div><dt>{{ __('bxstatus::t.span_all') }}</dt><dd>{{ $past['all'] === null ? __('bxstatus::t.nobody') : __('bxstatus::t.worked', ['percent' => Status::percent($past['all'])]) }}</dd></div>
                @if ($one->isTimed() && $one->ms !== null) <div><dt>{{ __('bxstatus::t.last') }}</dt><dd><bdi dir="ltr">{{ $one->ms }} ms</bdi></dd></div> @endif
                @if ($one->kind === 'beat' && $one->beat_at) <div><dt>{{ __('bxstatus::t.signal') }}</dt><dd>{{ $one->beat_at->diffForHumans() }}</dd></div> @endif
                @if ($one->valid_to) <div><dt>{{ __('bxstatus::t.valid') }}</dt><dd>{{ $one->valid_to->isoFormat('LL') }}</dd></div> @endif
                @if ($one->checked_at) <div><dt>{{ __('bxstatus::t.looked') }}</dt><dd>{{ $one->checked_at->diffForHumans() }}</dd></div> @endif
            </dl>
            @include('bxstatus::bars', ['days' => $past['days']])
        </section>
    @endif
    @if ($speed)
        <section class="bx-box bx-stack">
            <div class="bx-row is-apart"><h2 class="bx-head">{{ __('bxstatus::t.speed') }}</h2><div style="min-width: 11rem"><x-form.select name="span" wire:model.live="span" :aria-label="__('bxstatus::t.speed')">@foreach (['day', 'week', 'all'] as $key) <option value="{{ $key }}">{{ __("bxstatus::t.span_$key") }}</option> @endforeach</x-form.select></div></div>
            @if (count(array_filter(array_column($speed['points'], 1), fn ($ms) => $ms !== null)) > 1)
                @include('bxstatus::chart', ['points' => $speed['points'], 'span' => $span])
                <p class="bx-quiet">{{ __('bxstatus::t.usual', ['ms' => $speed['usual']]) }}@if ($speed['top']) · {{ __('bxstatus::t.top', ['ms' => $speed['top']]) }}@endif</p>
            @else <p class="bx-quiet">{{ __('bxstatus::t.nobody') }}</p> @endif
        </section>
    @endif
    @if ($ahead->isNotEmpty())
        <section class="bx-stack"><h2 class="bx-title" style="font-size: 1.3rem">{{ __('bxstatus::t.ahead') }}</h2>@foreach ($ahead as $event) <div class="bx-box" wire:key="ahead-{{ $event->id }}">@include('bxstatus::event', ['one' => $event, 'services' => null])</div> @endforeach</section>
    @endif
    <section class="bx-stack"><h2 class="bx-title" style="font-size: 1.3rem">{{ __('bxstatus::t.before') }}</h2>
        @forelse ($done as $event) <div class="bx-box" wire:key="done-{{ $event->id }}">@include('bxstatus::event', ['one' => $event, 'services' => null])</div> @empty <p class="bx-box">{{ __('bxstatus::t.nothing') }}</p> @endforelse
        {{ $done->links() }}
    </section>
</div>
