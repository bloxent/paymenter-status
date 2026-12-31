<?php

namespace Paymenter\Extensions\Others\BloxentStatus\Livewire;

use App\Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Livewire\WithPagination;
use Paymenter\Extensions\Others\BloxentStatus\Models\Event;
use Paymenter\Extensions\Others\BloxentStatus\Models\Part;
use Paymenter\Extensions\Others\BloxentStatus\Status;

class Page extends Component
{
    use WithPagination;

    public function render()
    {
        $parts = Part::where('is_on', true)->orderBy('sort')->orderBy('id')->get();
        $open = Status::open();
        $mine = Auth::check() ? $open->mapWithKeys(fn (Event $one): array => [$one->id => $one->parts->isEmpty() ? collect() : Status::services(Auth::user(), $one)]) : collect();

        return view('bxstatus::page', [
            'parts' => $parts, 'open' => $open, 'mine' => $mine, 'whole' => Status::whole($parts, $open), 'past' => Status::past($parts),
            'ahead' => Event::ahead()->with(['parts', 'updates'])->orderBy('starts_at')->limit(10)->get(),
            'done' => Event::where('ends_at', '<=', now())->with(['parts', 'updates'])->latest('starts_at')->paginate(8),
        ])->layoutData(['title' => __('bxstatus::t.status')]);
    }
}
