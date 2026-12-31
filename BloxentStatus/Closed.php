<?php

namespace Paymenter\Extensions\Others\BloxentStatus;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** While the shop is closed. The team gets in, payments arrive, and bills can be paid, or servers would be turned off. */
class Closed
{
    private const array OPEN = ['login', 'logout', '2fa', 'password.*', 'verification.*', 'oauth.*', 'invoices*', 'bxstatus.*', 'bxguard.*'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || $request->is('admin', 'admin/*', 'extensions/*', 'livewire/*', 'api/*') || $request->routeIs(...self::OPEN) || ! ($event = Status::closed()) || Auth::user()?->role_id) {
            return $next($request);
        }
        if ($event->closes === 'orders' && ! $request->routeIs('cart', 'products.checkout')) {
            return $next($request);
        }
        $page = response()->view('bxstatus::closed', ['event' => $event], 503);

        return $event->ends_at ? $page->header('Retry-After', (string) max(60, (int) now()->diffInSeconds($event->ends_at))) : $page;
    }
}
