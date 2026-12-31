<?php

namespace Paymenter\Extensions\Others\BloxentStatus;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Exceptions\DisplayException;
use App\Helpers\ExtensionHelper;
use App\Livewire\Dashboard;
use App\Livewire\Services\Show;
use App\Models\Order;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event as Bus;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentStatus\Livewire\Page;
use Paymenter\Extensions\Others\BloxentStatus\Models\Event;
use Paymenter\Extensions\Others\BloxentStatus\Models\Part;

use function Livewire\on;

#[ExtensionMeta(
    name: 'Status',
    description: 'A page that says what works: looks by itself every minute, planned work, news for those it concerns, and a closed sign for your shop.',
    version: '1.0.0',
    author: 'Bloxent by Zrzur',
    url: 'https://github.com/bloxent/paymenter-status',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48cmVjdCB4PSI4IiB5PSIxOCIgd2lkdGg9IjExMiIgaGVpZ2h0PSI5MiIgcng9IjIwIiBmaWxsPSIjNTc1MTk5Ii8+PHBhdGggZD0iTTIyIDY2SDQwTDUxIDQwTDcwIDkwTDgxIDY2SDEwNiIgc3Ryb2tlPSIjRjJBQjYyIiBzdHJva2Utd2lkdGg9IjEwIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiIGZpbGw9Im5vbmUiLz48L3N2Zz4=',
)]
class BloxentStatus extends Extension
{
    private const string PATH = 'extensions/Others/BloxentStatus/database/migrations';

    public function getConfig($values = []): array
    {
        return [
            ['name' => 'menu', 'type' => 'checkbox', 'label' => 'In the menu of the shop', 'default' => true, 'required' => false],
            ['name' => 'numbers', 'type' => 'checkbox', 'label' => 'Show how much of the time each part worked', 'default' => true, 'required' => false, 'description' => 'The last 90 days, in percent. Planned work does not count.'],
        ];
    }

    public function boot(): void
    {
        View::addNamespace('bxstatus', __DIR__.'/resources/views');
        Lang::addNamespace('bxstatus', __DIR__.'/lang');
        View::composer('bxstatus::page', fn ($view) => $view->with('numbers', (bool) ($this->config('numbers') ?? true)));
        Livewire::component('bxstatus.page', Page::class);
        foreach ([Part::class, Event::class] as $one) {
            Gate::policy($one, StatusPolicy::class);
        }
        Bus::listen('permissions', fn (): array => ['admin.bxstatus.view' => 'View the parts and events of the status page', 'admin.bxstatus.update' => 'Change them, write about them, close the shop']);

        Route::middleware('web')->get('/status', Page::class)->name('bxstatus.page');
        Route::middleware('throttle:60,1')->get('/status.json', [Said::class, 'json'])->name('bxstatus.json');
        Route::middleware('throttle:60,1')->get('/status.xml', [Said::class, 'feed'])->name('bxstatus.feed');
        ExtensionHelper::registerMiddleware(Closed::class);
        if ($this->config('menu') ?? true) {
            Bus::listen('navigation', fn (): array => ['name' => __('bxstatus::t.status'), 'route' => 'bxstatus.page', 'icon' => 'ri-pulse', 'priority' => 60]);
        }

        // A tab that was open before the shop closed.
        Bus::listen('eloquent.creating: '.Order::class, function (): void {
            if (! app()->runningInConsole() && ! Auth::user()?->role_id && Filament::getCurrentPanel()?->getId() !== 'admin' && Status::closed()) {
                throw new DisplayException(__('bxstatus::t.no_orders'));
            }
        });

        // At the top of the dashboard and of the service it is about, in every theme.
        on('render', fn ($component) => Auth::check() && ($component instanceof Show || $component instanceof Dashboard) ? function (string $html, callable $replace) use ($component): void {
            $rows = $this->mine()->filter(fn (Event $one): bool => $component instanceof Dashboard || Status::services(Auth::user(), $one)->contains('id', $component->service->id));
            if ($rows->isNotEmpty() && preg_match('/^\s*<[a-z][^>]*>/i', $html, $start)) {
                $replace($start[0].view('bxstatus::notice', ['rows' => $rows])->render().substr($html, strlen($start[0])));
            }
        } : null);

        if (app()->runningInConsole()) {
            Schedule::call(fn () => Probe::run())->name('bxstatus-look')->everyMinute()->withoutOverlapping(5)->onOneServer();
            Schedule::call(fn () => Probe::tidy())->name('bxstatus-tidy')->dailyAt('03:40')->onOneServer();
        }
    }

    /** What goes on now, or in the next two days, on something this person has. */
    private function mine()
    {
        return Status::open()->merge(Event::ahead()->where('starts_at', '<', now()->addDays(2))->with(['parts', 'updates'])->get())->filter(fn (Event $one): bool => Status::services(Auth::user(), $one)->isNotEmpty())->values();
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function upgraded($old = null): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations(self::PATH);
    }
}
