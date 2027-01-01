@use('Paymenter\Extensions\Others\BloxentStatus\Status')
<div class="bx bx-page" wire:poll.60s.visible>
    @include('bxstatus::kit')
    @include('bxstatus::days')
    <h1 class="bx-title">{{ __('bxstatus::t.status') }}</h1>
    <p role="status" class="bx-box bx-state bx-now {{ ['up' => 'is-good', 'work' => 'is-work', 'slow' => 'is-wait', 'down' => 'is-bad'][$whole] ?? '' }}" style="display: flex">{{ __("bxstatus::t.all_$whole") }}</p>
    @foreach ($open as $one) <div class="bx-box" wire:key="open-{{ $one->id }}">@include('bxstatus::event', ['services' => $mine[$one->id] ?? null])</div> @endforeach
    @foreach ($parts->groupBy(fn ($one) => (string) $one->group) as $group => $some)
        <section class="bx-box bx-stack">
            @if ($group !== '') <h2 class="bx-head">{{ $group }}</h2> @endif
            <ul class="bx-list">@foreach ($some as $part)
                <li class="bx-stack" style="gap: .5rem" wire:key="part-{{ $part->id }}">
                    <div class="bx-row is-apart"><div class="bx-stack" style="gap: .1rem"><a class="bx-link" style="font-weight: 600; color: inherit" href="{{ route('bxstatus.part', $part) }}">{{ $part->name }}</a>@if ($part->about) <span class="bx-quiet">{{ $part->about }}</span> @endif</div>@include('bxstatus::dot', ['is' => Status::part($part, $open)])</div>
                    @if ($numbers)
                        @include('bxstatus::bars', ['days' => $past[$part->id]['days']])
                        <div class="bx-row is-apart bx-quiet"><span>{{ __('bxstatus::t.days') }}</span><span>{{ $past[$part->id]['all'] === null ? __('bxstatus::t.nobody') : __('bxstatus::t.worked', ['percent' => Status::percent($past[$part->id]['all'])]) }}</span></div>
                    @endif
                </li>
            @endforeach</ul>
        </section>
    @endforeach
    @if ($ahead->isNotEmpty())
        <section class="bx-stack"><h2 class="bx-title" style="font-size: 1.3rem">{{ __('bxstatus::t.ahead') }}</h2>@foreach ($ahead as $one) <div class="bx-box" wire:key="ahead-{{ $one->id }}">@include('bxstatus::event', ['services' => null])</div> @endforeach</section>
    @endif
    <section class="bx-stack"><h2 class="bx-title" style="font-size: 1.3rem">{{ __('bxstatus::t.before') }}</h2>
        @forelse ($done as $one) <div class="bx-box" wire:key="done-{{ $one->id }}">@include('bxstatus::event', ['services' => null])</div> @empty <p class="bx-box">{{ __('bxstatus::t.nothing') }}</p> @endforelse
        {{ $done->links() }}
        <a class="bx-link bx-fit" href="{{ route('bxstatus.feed') }}">{{ __('bxstatus::t.feed') }}</a>
    </section>
</div>
