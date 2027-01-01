<?php

namespace Paymenter\Extensions\Others\BloxentStatus\Livewire;

use App\Livewire\Component;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Paymenter\Extensions\Others\BloxentStatus\Models\Event;
use Paymenter\Extensions\Others\BloxentStatus\Models\Part;
use Paymenter\Extensions\Others\BloxentStatus\Status;

/** One part: how it is now, how fast it answers, and what happened to it. */
class Look extends Component
{
    use WithPagination;

    public const array SPANS = ['day' => 1, 'week' => 7, 'all' => 90];

    #[Locked]
    public Part $part;

    #[Url(as: 'time')]
    public string $span = 'day';

    public function mount(Part $part): void
    {
        abort_unless($part->is_on, 404);
    }

    public function render()
    {
        $part = $this->part->refresh();
        abort_unless($part->is_on, 404);
        $span = isset(self::SPANS[$this->span]) ? $this->span : 'day';
        $open = Status::open();
        $numbers = (bool) config('bxstatus.numbers', true);
        $mine = fn ($query) => $query->whereKey($part->id);

        return view('bxstatus::look', [
            'one' => $part, 'now' => Status::part($part, $open), 'numbers' => $numbers, 'past' => $numbers ? Status::past(collect([$part]))[$part->id] : null,
            'speed' => $numbers && $part->isTimed() ? Status::speed($part, self::SPANS[$span]) : null,
            'open' => $open->filter(fn (Event $event): bool => $event->parts->contains('id', $part->id)),
            'ahead' => Event::ahead()->whereHas('parts', $mine)->with(['parts', 'updates'])->orderBy('starts_at')->limit(5)->get(),
            'done' => Event::where('ends_at', '<=', now())->whereHas('parts', $mine)->with(['parts', 'updates'])->latest('starts_at')->paginate(8),
        ])->layoutData(['title' => $part->name.' · '.__('bxstatus::t.status')]);
    }
}
