@extends('layouts.app')
@section('title', __('Shifts'))
@section('content')
@php($m = fn ($v) => App\Support\Money::format((int) $v))
<div class="head"><h1>{{ __('Shifts') }}</h1></div>
@unless($enabled)<div class="alert warn">{{ __('Shifts are switched off: they are only a record and do not affect sales, expenses or reports. You can switch them on in Settings.') }}</div>@endunless
@if($current)
    <div class="card">
        <h2>{{ __('Your shift is open since') }} {{ $current->created_at->format('Y-m-d h:i A') }}</h2>
        <p>{{ __('Opening cash') }}: <b>{{ $m($current->opening_cash) }}</b></p>
        <p class="muted">{{ __('Count the drawer and enter the amount to close the shift.') }}</p>
        <form class="row" method="post" action="{{ route('shifts.close') }}" onsubmit="return confirm(@js(__('Close the shift?')))">
            @csrf
            <input type="number" name="counted_cash" min="0" step="0.01" required placeholder="{{ __('Counted cash') }}">
            <input name="note" maxlength="200" placeholder="{{ __('Note') }}">
            <button class="btn danger">{{ __('Close shift') }}</button>
        </form>
    </div>
@else
    <form class="card row" method="post" action="{{ route('shifts.open') }}">
        @csrf
        <input type="number" name="opening_cash" min="0" step="0.01" required placeholder="{{ __('Opening cash') }}">
        <button class="btn primary">{{ __('Open shift') }}</button>
    </form>
@endif
<div class="card"><div class="table-wrap"><table>
    <thead><tr><th>{{ __('Cashier') }}</th><th>{{ __('From') }}</th><th>{{ __('To') }}</th><th>{{ __('Opening cash') }}</th><th>{{ __('Expected cash') }}</th><th>{{ __('Counted cash') }}</th><th>{{ __('Difference') }}</th></tr></thead>
    @foreach($shifts as $s)
        <tr><td>{{ $s->user->name }}</td><td class="num">{{ $s->created_at->format('m-d H:i') }}</td><td class="num">{{ $s->closed_at?->format('m-d H:i') ?? '—' }}</td><td class="num">{{ $m($s->opening_cash) }}</td>
            @if($s->closed_at)
                <td class="num">{{ $s->expected_cash === null ? '—' : $m($s->expected_cash) }}</td><td class="num">{{ $m($s->counted_cash) }}</td><td>@if($s->expected_cash === null) — @else<span @class(['badge', 'bad' => $s->counted_cash !== $s->expected_cash]) dir="ltr">{{ $m($s->counted_cash - $s->expected_cash) }}</span>@endif</td>
            @else
                <td colspan="3"><span class="badge">{{ __('Open') }}</span></td>
            @endif
        </tr>
    @endforeach
</table></div>@include('layouts.pager', ['page' => $shifts])</div>
@endsection
