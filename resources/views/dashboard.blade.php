@extends('layouts.app')
@section('title', __('Dashboard'))
@section('content')
@php
    $m = fn ($v) => App\Support\Money::format((int) $v);
    $change = $yesterday['sales'] ? round(($today['sales'] - $yesterday['sales']) / $yesterday['sales'] * 100) : null;
    $hourRows = collect($hours)->map(fn ($total, $hour) => ['label' => (string) $hour, 'total' => $total])->all();
    $categoryTotal = max(1, (int) $categories->sum('amount'));
@endphp
<div class="head"><h1>{{ __('Dashboard') }}</h1><a class="btn primary" href="{{ route('pos') }}">🧾 {{ __('New sale') }}</a></div>
<div class="grid g4">
    <x-stat :label="__('Today\'s sales')" :value="$m($today['sales'])">
        @if($change !== null)<small class="{{ $change >= 0 ? 'up' : 'down' }}" dir="ltr">{{ $change >= 0 ? '▲' : '▼' }} {{ abs($change) }}%</small>@endif
    </x-stat>
    <x-stat :label="__('Today\'s invoices')" :value="$today['count']" :hint="__('Average invoice').': '.$m($today['average'])" />
    <x-stat :label="__('Today\'s net profit')" :value="$m($today['net'])" :hint="__('After cost, waste and expenses')" />
    <x-stat :label="__('Today\'s expenses')" :value="$m($today['expenses'])" />
</div>
<div class="grid g4">
    <x-stat :label="__('Month sales')" :value="$m($month['sales'])" :hint="__('EGP')" />
    <x-stat :label="__('Month gross profit')" :value="$m($month['gross'])" />
    <x-stat :label="__('Month expenses')" :value="$m($month['expenses'])" />
    <x-stat :label="__('Month net profit')" :value="$m($month['net'])" />
</div>
<div class="grid g2">
    <div class="card"><h2>{{ __('Sales in the last 14 days') }}</h2><x-bars :rows="$days->all()" /></div>
    <div class="card"><h2>{{ __('Today by hour') }}</h2><x-bars :rows="$hourRows" /></div>
</div>
<div class="grid g3">
    <div class="card">
        <h2>{{ __('Best sellers (14 days)') }}</h2>
        <table>
            @forelse($top as $row)
                <tr><td>{{ app()->getLocale() === 'ar' ? $row->name_ar : $row->name_en }}</td><td class="num">× {{ $row->qty }}</td></tr>
            @empty
                <tr><td class="muted">{{ __('No sales yet') }}</td></tr>
            @endforelse
        </table>
    </div>
    <div class="card">
        <h2>{{ __('Sales by category (14 days)') }}</h2>
        <table>
            @forelse($categories as $row)
                <tr><td>{{ (app()->getLocale() === 'ar' ? $row->name_ar : $row->name_en) ?? '—' }}<div class="meter"><i style="width:{{ round($row->amount / $categoryTotal * 100) }}%"></i></div></td><td class="num">{{ $m($row->amount) }}</td></tr>
            @empty
                <tr><td class="muted">{{ __('No sales yet') }}</td></tr>
            @endforelse
        </table>
    </div>
    <div class="card">
        <h2>🫘 <a href="{{ route('yield') }}">{{ __('Coffee beans in stock') }}</a></h2>
        <table>@foreach($beans as $bean)<tr><td>{{ $bean->name }}</td><td class="num"><span @class(['badge', 'bad' => $bean->stock <= $bean->low_stock_at])>{{ $bean->displayStock() }}</span></td></tr>@endforeach</table>
    </div>
</div>
<div class="grid g3">
    <div class="card">
        <h2>⚠️ {{ __('Low ingredients') }}</h2>
        <table>
            @forelse($lowIngredients as $i)
                <tr><td>{{ $i->name }}</td><td class="num"><span class="badge bad">{{ $i->displayStock() }}</span></td></tr>
            @empty
                <tr><td class="muted">{{ __('All stock levels are good') }}</td></tr>
            @endforelse
        </table>
    </div>
    <div class="card">
        <h2>⚠️ {{ __('Low stock') }}</h2>
        <table>
            @forelse($low as $p)
                <tr><td><div class="named"><img class="thumb" src="{{ $p->imageUrl() }}" alt="">{{ $p->name }}</div></td><td><span class="badge bad">{{ $p->stock }}</span></td></tr>
            @empty
                <tr><td class="muted">{{ __('All stock levels are good') }}</td></tr>
            @endforelse
        </table>
    </div>
    <div class="card">
        <h2>{{ __("Today's payments") }}</h2>
        <table>@foreach(['cash' => 'Cash', 'card' => 'Card', 'wallet' => 'Wallet'] as $key => $label)<tr><td>{{ __($label) }}</td><td class="num">{{ $m($payments[$key] ?? 0) }}</td></tr>@endforeach</table>
        @if($openShifts !== null)
        <h2 style="margin-top:16px">🕒 {{ __('Open shifts') }}</h2>
        <table>
            @forelse($openShifts as $s)
                <tr><td>{{ $s->user->name }}</td><td class="num">{{ $s->created_at->format('h:i A') }}</td></tr>
            @empty
                <tr><td class="muted">{{ __('No open shifts') }}</td></tr>
            @endforelse
        </table>
        @endif
    </div>
</div>
<div class="card" style="margin-top:16px">
    <h2>{{ __('Latest invoices') }}</h2>
    <div class="table-wrap"><table>
        @forelse($recent as $i)
            <tr><td><a href="{{ route('invoices.show', $i) }}"><b>{{ $i->number }}</b></a></td><td>{{ $i->customer_name ?: '—' }}</td><td>{{ __('order.'.$i->order_type) }}</td><td class="num">{{ $m($i->total) }}</td><td>@if($i->isVoid())<span class="badge bad">{{ __('Cancelled') }}</span>@endif</td></tr>
        @empty
            <tr><td class="muted">{{ __('No sales yet') }}</td></tr>
        @endforelse
    </table></div>
</div>
@endsection
