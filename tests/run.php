<?php
// tests/run.php: runs in a Paymenter with this extension in place, everything is rolled back at the end. Started by tests/run.sh.
chdir('/app');
require '/app/vendor/autoload.php';
require '/tmp/bx-assert.php';
$app = require '/app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Exceptions\DisplayException;
use App\Livewire\Dashboard;
use App\Livewire\Services\Show;
use App\Models\{Category, Currency, Order, Product, Role, Service, User, UserSession};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{Auth, Cache, DB, Http, Mail, Schema};
use Illuminate\Support\{Once, Str};
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentStatus\{Probe, Status};
use Paymenter\Extensions\Others\BloxentStatus\Admin\Resources\{EventResource, PartResource};
use Paymenter\Extensions\Others\BloxentStatus\Livewire\Page;
use Paymenter\Extensions\Others\BloxentStatus\Models\{Day, Event, Part};

$good = $bad = 0;
function is(string $what, mixed $want, mixed $got): void
{
    global $good, $bad;
    if ($want === $got) { $good++; return; }
    $bad++; echo "WRONG  $what: wanted ".json_encode($want, 256).', got '.Str::limit(json_encode($got, 256), 300)."\n";
}
function has(string $what, string $needle, string $in, bool $yes = true): void { is($what, $yes, str_contains($in, $needle)); }
function no(string $what, string $why, Closure $do): void { try { $do(); is($what, $why, 'nothing stopped it'); } catch (Refused|DisplayException $e) { is($what, $why, $e->getMessage()); } catch (ValidationException $e) { is($what, $why, 'validation'); } }

if (! Schema::hasTable('ext_bloxent_status_parts')) { echo "Turn the extension on first.\n"; exit(1); }
$app->instance('db.transactions', $tm = new Illuminate\Foundation\Testing\DatabaseTransactionsManager([DB::getDefaultConnection()])); DB::connection()->setTransactionManager($tm);
DB::beginTransaction();
$end = fn () => (function () { [$all, $this->terminatingCallbacks] = [$this->terminatingCallbacks, []]; foreach ($all as $one) $this->call($one); })->call(app());
Illuminate\Support\Facades\Event::listen(Illuminate\Foundation\Events\Terminating::class, $end);
try {
    Mail::fake(); Cache::setDefaultDriver('array'); config(['cache.limiter' => 'array']); $code = Currency::first()->code; Event::query()->delete(); Part::query()->delete(); Carbon::setTestNow($t0 = Carbon::parse('2027-03-10 12:00:00'));
    $app->instance(Illuminate\Foundation\Vite::class, new class { public function __invoke() { return new Illuminate\Support\HtmlString(''); } public function __call($name, $with) { return ''; } });
    $person = fn (?int $role = null) => tap(User::withoutEvents(fn () => User::create(['first_name' => 'Anna', 'last_name' => 'Lang', 'email' => strtolower(Str::random(12)).'@example.com', 'password' => 'x'])), fn ($u) => $u->forceFill(['role_id' => $role, 'email_verified_at' => now()])->saveQuietly())->fresh();
    $cat = Category::create(['name' => 'T', 'slug' => 't-'.Str::lower(Str::random(6))]); $product = fn (string $name) => tap(Product::create(['name' => $name, 'slug' => 'b-'.Str::lower(Str::random(8)), 'category_id' => $cat->id]), function ($p) use ($code) { $plan = $p->plans()->create(['name' => 'm', 'type' => 'recurring', 'billing_period' => 1, 'billing_unit' => 'month']); $plan->prices()->create(['currency_code' => $code, 'price' => 5, 'setup_fee' => 0]); });
    $has = fn (User $u, Product $p, string $state = 'active') => Service::withoutEvents(fn () => Order::withoutEvents(fn () => Order::create(['user_id' => $u->id, 'currency_code' => $code]))->services()->create(['user_id' => $u->id, 'currency_code' => $code, 'product_id' => $p->id, 'plan_id' => $p->plans()->first()->id, 'price' => 5, 'quantity' => 1, 'status' => $state, 'expires_at' => now()->addMonth()]));
    $part = fn (array $with = []) => Part::create($with + ['name' => 'Web', 'kind' => 'http', 'target' => 'https://a.example', 'is_on' => true]);
    $after = fn (int $minutes) => Carbon::setTestNow(now()->addMinutes($minutes)); $now = fn (Part $p) => Status::part($p->fresh(), Status::open());

    // Looking.
    $w = $part(['word' => 'Hello', 'slow_ms' => null]); $ok = 200; $text = 'Hello there'; Http::fake(function () use (&$ok, &$text) { return $ok === 0 ? throw new Illuminate\Http\Client\ConnectionException('secret-host refused') : Http::response($text, $ok); });
    is('nobody looked', 'unknown', $now($w)); is('one', 1, Probe::run()); is('works', 'up', $now($w)); $ok = 500; $after(1); Probe::run(); is('one miss is a hiccup', ['up', 0], [$now($w), Event::count()]); $ok = 200; $after(1); Probe::run(); is('forgotten', 0, $w->fresh()->fails); $ok = 503; foreach ([1, 2] as $n) { $after(1); Probe::run(); } is('two are a fact', ['down', 1, 'Answers with 503'], [$now($w), Event::where('is_auto', true)->count(), $w->fresh()->said]); $after(1); Probe::run(); is('one event', 1, Event::count()); is('its name', __('bxstatus::t.auto', ['part' => 'Web']), Event::first()->said()); $ok = 200; $after(1); Probe::run(); is('solved by itself', ['up', 'solved', true], [$now($w), Event::first()->state, Event::first()->isOver()]);
    is('counted', [7, 3], [$d = (int) Day::where('part_id', $w->id)->value('checks'), (int) Day::where('part_id', $w->id)->value('up')]); $text = 'Bye'; $after(1); Probe::run(); is('the words are missing', 'Without the words you gave', $w->fresh()->said); $ok = 0; $after(1); Probe::run(); is('no answer', ['No answer', 'down'], [$w->fresh()->said, $now($w)]); $e = Event::where('is_auto', true)->latest('id')->first(); Status::say($e, 'found', 'A cable'); $ok = 200; $text = 'Hello'; $after(1); Probe::run(); is('the team wrote: theirs to close', false, $e->fresh()->isOver()); Status::say($e, 'solved', 'New cable'); is('closed', true, $e->fresh()->isOver()); $after(20); is('nobody looked for long', 'unknown', $now($w)); is('off is not looked at', 0, tap(0, fn () => $w->update(['is_on' => false])) + Probe::run()); $w->update(['is_on' => true]);
    $socket = stream_socket_server('tcp://127.0.0.1:0'); $port = parse_url('tcp://'.stream_socket_get_name($socket, false), PHP_URL_PORT); $p1 = $part(['name' => 'Port', 'kind' => 'tcp', 'target' => "127.0.0.1:$port"]); $p2 = $part(['name' => 'Shut', 'kind' => 'tcp', 'target' => '127.0.0.1:1']); $p3 = $part(['name' => 'Nowhere', 'kind' => 'tcp', 'target' => 'no.such.host.invalid:80']); Probe::run(); is('ports', [null, true, true], [$p1->fresh()->said, $p2->fresh()->said !== null, $p3->fresh()->said !== null]); is('how fast', true, $p1->fresh()->ms !== null && $p1->fresh()->ms < 2000); $after(1); Probe::run(); is('each its event', 2, Event::open()->where('is_auto', true)->count()); Part::whereKeyNot($w->id)->delete(); Event::query()->delete();
    Probe::note($w, true, 900, null); is('fast enough', 'up', $w->state); $w->update(['slow_ms' => 500]); Probe::note($w, true, 900, null); is('slow', 'slow', $w->state); Probe::note($w, true, 100, null); is('fast', 'up', $w->state);

    // Planned work.
    $k = Event::create(['kind' => 'work', 'title' => 'New disks', 'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2)]); $k->parts()->attach($w); is('planned', ['planned', 'up', 1], [$k->now(), $now($w), Event::ahead()->count()]); $after(61); is('running', ['running', 'work'], [$k->fresh()->now(), $now($w)]); $n = Day::sum('checks'); $ok = 500; foreach ([1, 1, 1] as $m) { $after($m); Probe::run(); } is('no failure', [0, 0], [Day::sum('checks') - $n, Event::where('is_auto', true)->count()]); $after(60); is('done', 'done', $k->fresh()->now()); $ok = 200; Probe::run(); is('works', 'up', $now($w));

    // By hand, and percent.
    is('never rounded up', ['99.99', '100', '99.9', '0', null], array_map(Status::percent(...), [99.999, 100.0, 99.9, 0.0, null])); $h = $part(['name' => 'Phone', 'kind' => 'hand', 'target' => null]); $h->forceFill(['created_at' => now()->subDays(10)])->save(); is('all well', 100.0, Status::past(collect([$h->fresh()]))[$h->id]['all']); $mk = function (int $from, int $to, string $level = 'down') use ($h) { $e = Event::create(['kind' => 'problem', 'title' => 'x', 'state' => 'solved', 'level' => $level, 'starts_at' => now()->startOfDay()->subDay()->addHours($from), 'ends_at' => now()->startOfDay()->subDay()->addHours($to)]); $e->parts()->attach($h); return $e; }; $mk(0, 6); $mk(3, 12); $mk(13, 20, 'slow'); $x = Status::past(collect([$h->fresh()]))[$h->id]; is('half a day, not counted twice', 50.0, round($x['days'][now()->subDay()->toDateString()], 0)); is('before it was there', null, $x['days'][now()->subDays(20)->toDateString()]); is('ninety', 90, count($x['days'])); Event::query()->delete();

    // Whom it concerns.
    $game = $product('Rust'); $other = $product('Web page'); $w->update(['products' => [(string) $game->id]]); $a = $person(); $b = $person(); $c = $person(); $sa = $has($a, $game); $has($b, $other); $has($c, $game, 'cancelled'); $e = Event::create(['kind' => 'problem', 'title' => 'Slow <b>disk</b>', 'state' => 'looking', 'starts_at' => now()]); $e->parts()->attach($w); $e->load('parts'); is('who has something there', [$a->id], Status::concerned($e)->all()); is('their service', [1, 0], [Status::services($a, $e)->count(), Status::services($b, $e)->count()]);
    Auth::login($a); has('on the dashboard', 'Slow &lt;b&gt;', Livewire::test(Dashboard::class)->html()); has('at the service', 'Slow &lt;b&gt;', Livewire::actingAs($a)->test(Show::class, ['service' => $sa])->html()); Auth::login($b); has('not for others', 'Slow &lt;b&gt;', Livewire::test(Dashboard::class)->html(), false);
    is('one letter', 1, Status::tell($e)); is('told once', 0, Status::tell($e->fresh())); Status::say($e, 'watching', 'Better'); is('and again when it changed', 1, Status::tell($e->fresh())); is('watching is up', 'up', $now($w)); has('the letter', 'Better', json_encode([App\Models\EmailLog::where('user_id', $a->id)->get(), App\Models\Notification::where('user_id', $a->id)->get()])); $all = Event::create(['kind' => 'problem', 'title' => 'All', 'starts_at' => now()])->load('parts'); is('everybody', true, Status::concerned($all)->contains($b->id)); is('the whole page', 'down', Status::whole(Part::all(), Status::open())); $all->delete();

    // The page.
    Auth::logout(); $html = Livewire::test(Page::class)->html(); has('title', 'Slow &lt;b&gt;', $html); has('never the address', 'a.example', $html, false); has('nor whose', 'Yours:', $html, false); has('yours', __('bxstatus::t.yours', ['services' => $sa->label]), Livewire::actingAs($a)->test(Page::class)->html()); Auth::logout();
    $open = function (string $url, ?User $u = null, string $how = 'GET') use ($app) { Once::flush(); Auth::forgetGuards(); session()->flush(); Filament\Facades\Filament::setCurrentPanel(null); if ($u) { Auth::login($u); session(['ulid' => UserSession::create(['user_id' => $u->id, 'ip_address' => '192.0.2.1', 'user_agent' => 'x', 'last_activity' => now()])->ulid, 'user_session' => 1]); } $q = Request::create($url, $how); $q->setLaravelSession(session()->driver()); $x = $app->handle($q); return [$x->getStatusCode(), $x->getContent(), $x->headers->get('Retry-After')]; };
    [$s, $j] = $open('/status.json'); $j = json_decode($j, true); is('for programs', [200, 'up', 'Web'], [$s, $j['state'], $j['parts'][0]['name']]); is('without the address', false, str_contains(json_encode($j), 'example')); [$s, $x] = $open('/status.xml'); is('feed', [200, 1], [$s, count(simplexml_load_string($x)->entry)]); is('open for all', 200, $open('/status')[0]);

    // The closed sign.
    Event::query()->delete(); $e = Event::create(['kind' => 'work', 'title' => 'Moving', 'closes' => 'orders', 'starts_at' => now()->subMinute(), 'ends_at' => now()->addHour()]); is('no orders', [200, 503, 503], [$open('/')[0], $open('/cart')[0], $open("/products/$cat->slug/$game->slug/checkout")[0]]); $e->update(['closes' => 'all']); [$s, $x, $r] = $open('/'); is('closed', [503, '3600'], [$s, $r]); has('says so', 'Moving', $x); is('still open', [200, 200], [$open('/login')[0], $open('/status')[0]]); is('payments arrive', true, $open('/extensions/none', null, 'POST')[0] !== 503); is('admin', true, $open('/admin')[0] !== 503); $chief = $person(Role::create(['name' => 't'.Str::random(5), 'permissions' => ['admin.bxstatus.view', 'admin.bxstatus.update']])->id);
    $mw = new Paymenter\Extensions\Others\BloxentStatus\Closed; $pass = function (?User $u, string $path) use ($mw, $app) { Once::flush(); Auth::forgetGuards(); if ($u) Auth::login($u); $q = Request::create($path); $q->setRouteResolver(fn () => app('router')->getRoutes()->match($q)); return $mw->handle($q, fn () => response('in'))->getStatusCode(); }; is('the team gets in', 200, $pass($chief, '/')); is('customers do not', 503, $pass($a, '/dashboard')); is('but to their bills', 200, $pass($a, '/invoices')); $e->update(['ends_at' => now()->subSecond()]); is('open again by the clock', 200, $pass($a, '/dashboard'));

    // The team.
    Once::flush(); Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin')); $helper = $person(Role::create(['name' => 't'.Str::random(5), 'permissions' => ['admin.bxstatus.view']])->id); foreach ([[$chief, true, true], [$helper, true, false], [$a, false, false]] as $n => [$u, $see, $may]) { Auth::login($u); is("team $n", [$see, $may], [PartResource::canViewAny(), $u->can('create', Event::class)]); } Auth::login($chief);
    $make = function (string $page, array $with) { $x = Livewire::test($page)->mountAction('create'); foreach ($with as $k => $v) $x->set("mountedActions.0.data.$k", $v); return array_keys($x->callMountedAction()->errors()->toArray()); }; $page = PartResource\Pages\ManageParts::class; is('no address', true, $make($page, ['name' => 'P', 'kind' => 'http', 'target' => 'file:///etc/passwd']) !== []); is('no port', true, $make($page, ['name' => 'P', 'kind' => 'tcp', 'target' => 'node1']) !== []); is('a port', [], $make($page, ['name' => 'Node', 'kind' => 'tcp', 'target' => 'node1.example.com:8080', 'products' => [$game->id]])); is('kept', [$game->id], array_map(intval(...), Part::where('name', 'Node')->first()->products)); has('list', 'Node', Livewire::test($page)->html());
    $page = EventResource\Pages\ManageEvents::class; is('work needs an end', true, $make($page, ['kind' => 'work', 'title' => 'W', 'starts_at' => '2027-04-01 10:00']) !== []); is('and after the start', true, $make($page, ['kind' => 'work', 'title' => 'W', 'starts_at' => '2027-04-01 10:00', 'ends_at' => '2027-04-01 09:00']) !== []); is('a problem', [], $make($page, ['kind' => 'problem', 'title' => 'Oh', 'parts' => [$w->id]])); $e = Event::where('title', 'Oh')->first(); is('about', 1, $e->parts()->count()); $do = function (string $what, $row, array $with = []) use ($page) { $x = Livewire::test($page)->mountTableAction($what, $row->fresh()); foreach ($with as $k => $v) $x->set("mountedActions.0.data.$k", $v); return $x->callMountedAction()->errors()->toArray(); }; $do('say', $e, ['state' => 'found', 'text' => 'It was us']); is('said', ['found', 'It was us'], [$e->fresh()->state, $e->updates()->first()->text]); $do('tell', $e); is('told', 'found', $e->fresh()->told); $do('end', $e); is('over', true, $e->fresh()->isOver()); Filament\Facades\Filament::setCurrentPanel(null);

    Event::create(['kind' => 'problem', 'state' => 'looking', 'is_auto' => true, 'starts_at' => now()->subHour()])->parts()->attach($w); Event::create(['kind' => 'work', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2)])->parts()->attach($w); foreach (['en', 'ar', 'de', 'es', 'fr', 'ru', 'zh'] as $t) { app()->setLocale($t); Auth::login($a); $h = Livewire::actingAs($a)->test(Page::class)->html().Livewire::test(Dashboard::class)->html().view('bxstatus::closed', ['event' => Event::first()->setAttribute('title', null)])->render(); has("pages in $t", 'bxstatus::t.', $h, false); } app()->setLocale('en'); Carbon::setTestNow();
} catch (Throwable $e) {
    $bad++; echo 'BROKE  '.$e::class.': '.Str::limit($e->getMessage(), 600).' at '.$e->getFile().':'.$e->getLine()."\n".Str::limit($e->getTraceAsString(), 900)."\n";
} finally {
    while (DB::transactionLevel()) DB::rollBack();
}
echo "$good right, $bad wrong\n"; exit($bad ? 1 : 0);
