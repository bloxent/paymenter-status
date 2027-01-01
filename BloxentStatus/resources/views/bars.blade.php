{{-- Ninety days of one part, a bar each. --}}
@use('Paymenter\Extensions\Others\BloxentStatus\Status')
<div class="bx-days" aria-hidden="true">@foreach ($days as $day => $percent) <i @class(['is-good' => $percent !== null && $percent >= 99.9, 'is-wait' => $percent !== null && $percent < 99.9 && $percent >= 95, 'is-bad' => $percent !== null && $percent < 95]) title="{{ \Illuminate\Support\Carbon::parse($day)->isoFormat('LL') }}: {{ $percent === null ? __('bxstatus::t.nobody') : Status::percent($percent).'%' }}"></i> @endforeach</div>
