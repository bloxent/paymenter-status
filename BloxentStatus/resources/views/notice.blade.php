<section class="bx" style="margin-block: 0 1rem">
    @include('bxstatus::kit')
    <div class="bx-box"><ul class="bx-list">@foreach ($rows as $one)
        <li class="bx-row is-apart"><div class="bx-stack" style="gap: .2rem"><span class="bx-state {{ $one->kind === 'work' ? 'is-wait' : ($one->state === 'watching' ? 'is-wait' : 'is-bad') }}" style="font-size: 1rem; font-weight: 600">{{ $one->said() }}</span>
            <span class="bx-quiet">{{ $one->updates->first()?->text ? \Illuminate\Support\Str::limit($one->updates->first()->text, 160) : ($one->kind === 'work' ? $one->starts_at->isoFormat('LLL') : __('bxstatus::t.now_'.$one->now())) }}</span></div>
            <a class="bx-link" href="{{ route('bxstatus.page') }}" wire:navigate>{{ __('bxstatus::t.more') }}</a></li>
    @endforeach</ul></div>
</section>
