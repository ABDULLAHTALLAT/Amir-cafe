@extends('layouts.app')
@section('title', __('Dashboard'))
@section('content')
@php($m = fn ($v) => App\Support\Money::format((int) $v))
<div class="head"><h1>{{ __('Dashboard') }}</h1><a class="btn primary" href="{{ route('pos') }}">🧾 {{ __('New sale') }}</a></div>
<div class="grid g4">
    <div class="card stat"><small>{{ __("Today's sales") }}</small><b>{{ $m($sales) }}</b><small>{{ __('EGP') }}</small></div>
    <div class="card stat"><small>{{ __("Today's invoices") }}</small><b>{{ $count }}</b></div>
    <div class="card stat"><small>{{ __('Average invoice') }}</small><b>{{ $m($average) }}</b><small>{{ __('EGP') }}</small></div>
    <div class="card stat"><small>{{ __('Estimated gross profit') }}</small><b>{{ $m($profit) }}</b><small>{{ __('Sales minus tax and product cost') }}</small></div>
</div>
<div class="grid g2">
    <div class="card">
        <h2>{{ __('Sales in the last 7 days') }}</h2>
        @php($max = max(1, $week->max('total')))
        <div class="bars">
            @foreach($week as $day)
                <div><span class="num">{{ number_format($day['total'] / 100) }}</span><i style="height:{{ round($day['total'] / $max * 75) }}%"></i><span>{{ $day['label'] }}</span></div>
            @endforeach
        </div>
    </div>
    <div class="card">
        <h2>⚠️ {{ __('Low stock') }}</h2>
        <div class="table-wrap"><table>
            @forelse($low as $p)
                <tr><td>{{ $p->icon }} {{ $p->name }}</td><td><span class="badge bad">{{ $p->stock }}</span></td></tr>
            @empty
                <tr><td class="muted">{{ __('All stock levels are good') }}</td></tr>
            @endforelse
        </table></div>
    </div>
</div>
<div class="grid g2">
    <div class="card">
        <h2>{{ __('Best sellers (7 days)') }}</h2>
        <div class="table-wrap"><table>
            @forelse($top as $row)
                <tr><td>{{ app()->getLocale() === 'ar' ? $row->name_ar : $row->name_en }}</td><td class="num">× {{ $row->qty }}</td><td class="num">{{ $m($row->amount) }}</td></tr>
            @empty
                <tr><td class="muted">{{ __('No sales yet') }}</td></tr>
            @endforelse
        </table></div>
        <h2 style="margin-top:18px">{{ __("Today's payments") }}</h2>
        <table>@foreach(['cash' => 'Cash', 'card' => 'Card', 'wallet' => 'Wallet'] as $key => $label)<tr><td>{{ __($label) }}</td><td class="num">{{ $m($payments[$key] ?? 0) }}</td></tr>@endforeach</table>
    </div>
    <div class="card">
        <h2>{{ __('Latest invoices') }}</h2>
        <div class="table-wrap"><table>
            @forelse($recent as $i)
                <tr><td><a href="{{ route('invoices.show', $i) }}"><b>{{ $i->number }}</b></a></td><td>{{ $i->customer_name ?: '—' }}</td><td class="num">{{ $m($i->total) }}</td><td>@if($i->isVoid())<span class="badge bad">{{ __('Cancelled') }}</span>@endif</td></tr>
            @empty
                <tr><td class="muted">{{ __('No sales yet') }}</td></tr>
            @endforelse
        </table></div>
    </div>
</div>
@endsection
