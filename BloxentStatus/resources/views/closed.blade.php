{{-- Stands alone: it must work while everything else is taken apart. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>{{ __('bxstatus::t.closed') }} · {{ config('app.name') }}</title>
    <style>
        :root { color-scheme: light dark; --ground: #f1f2f5; --box: #fff; --ink: #17191e; --quiet: #555b67; --line: #d5d8df; }
        @media (prefers-color-scheme: dark) { :root { --ground: #14161a; --box: #1e2127; --ink: #f1f2f5; --quiet: #a9afbb; --line: #333843; } }
        body { margin: 0; min-height: 100vh; min-height: 100dvh; display: grid; place-items: center; background: var(--ground); color: var(--ink); font: 1.0625rem/1.6 system-ui, sans-serif; }
        main { width: min(34rem, 100% - 2rem); box-sizing: border-box; background: var(--box); border: 1px solid var(--line); border-radius: 1rem; padding: clamp(1.25rem, 5vw, 2.25rem); }
        h1 { margin: 0 0 .75rem; font-size: clamp(1.4rem, 5vw, 1.9rem); line-height: 1.2; } p { margin: 0 0 1rem; white-space: pre-line; overflow-wrap: anywhere; } .quiet { color: var(--quiet); font-size: .9375rem; }
        nav { display: flex; flex-wrap: wrap; gap: .5rem 1.25rem; } a { color: inherit; text-underline-offset: .2em; } a:focus-visible { outline: 2px solid; outline-offset: 3px; }
    </style>
</head>
<body><main>
    <h1>{{ $event->title ?: __('bxstatus::t.closed') }}</h1>
    <p>{{ $event->updates->first()?->text ?? __($event->closes === 'orders' ? 'bxstatus::t.no_orders' : 'bxstatus::t.closed_about') }}</p>
    @if ($event->ends_at) <p class="quiet">{{ __('bxstatus::t.until', ['time' => $event->ends_at->isoFormat('LLL')]) }}</p> @endif
    <nav><a href="{{ route('bxstatus.page') }}">{{ __('bxstatus::t.status') }}</a>@auth <a href="{{ route('invoices') }}">{{ __('bxstatus::t.bills') }}</a> @else <a href="{{ route('login') }}">{{ __('bxstatus::t.sign_in') }}</a> @endauth</nav>
</main></body>
</html>
