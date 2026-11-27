@extends('layouts.app')
@section('title', __('Reports'))
@section('content')
@php
    $m = fn ($v) => App\Support\Money::format((int) $v);
    $ar = app()->getLocale() === 'ar';
    $hourRows = collect($hours)->map(fn ($total, $hour) => ['label' => (string) $hour, 'total' => $total])->all();
@endphp
<div class="head"><h1>{{ __('Reports') }}</h1><button class="btn" onclick="window.print()">🖨️ {{ __('Print') }}</button></div>
<x-range :from="$from" :to="$to" />
<div class="grid g2">
    <div class="card">
        <h2>{{ __('Profit and loss') }}</h2>
        <table>
            @foreach(['sales' => 'Sales', 'tax' => 'Tax', 'cost' => 'Cost of goods sold', 'gross' => 'Gross profit', 'waste' => 'Ingredient waste', 'expenses' => 'Expenses', 'net' => 'Net profit'] as $key => $label)
                <tr><td>{{ __($label) }}</td><td class="num"><b>{{ $m($summary[$key]) }}</b></td></tr>
            @endforeach
        </table>
        <p class="muted">{{ __('Invoices') }}: {{ $summary['count'] }} · {{ __('Average invoice') }}: {{ $m($summary['average']) }} · {{ __('Discount') }}: {{ $m($summary['discount']) }}</p>
    </div>
    <div class="card">
        <h2>{{ __('Payment') }}</h2>
        <table>@foreach(['cash' => 'Cash', 'card' => 'Card', 'wallet' => 'Wallet'] as $key => $label)<tr><td>{{ __($label) }}</td><td class="num">{{ $m($payments[$key] ?? 0) }}</td></tr>@endforeach</table>
        <h2 style="margin-top:16px">{{ __('Order type') }}</h2>
        <table>@foreach(['takeaway', 'dine_in', 'delivery'] as $type)<tr><td>{{ __('order.'.$type) }}</td><td class="num">{{ $m($orderTypes[$type] ?? 0) }}</td></tr>@endforeach</table>
    </div>
</div>
<div class="card"><h2>{{ __('Busy hours') }}</h2><x-bars :rows="$hourRows" /></div>
<div class="grid g2">
    <div class="card"><h2>{{ __('Category') }}</h2><table>@foreach($categories as $c)<tr><td>{{ ($ar ? $c->name_ar : $c->name_en) ?? '—' }}</td><td class="num">{{ $m($c->amount) }}</td></tr>@endforeach</table></div>
    <div class="card"><h2>{{ __('Cashier') }}</h2><table>@foreach($cashiers as $c)<tr><td>{{ $c->name }}</td><td class="num">{{ $c->orders }}</td><td class="num">{{ $m($c->amount) }}</td></tr>@endforeach</table></div>
</div>
<div class="card" style="margin-top:16px">
    <h2>{{ __('Top 20 products') }}</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Sales') }}</th><th>{{ __('Cost') }}</th><th>{{ __('Margin') }}</th></tr></thead>
        @forelse($products as $p)
            <tr><td>{{ $ar ? $p->name_ar : $p->name_en }}</td><td>{{ $p->qty }}</td><td class="num">{{ $m($p->amount) }}</td><td class="num">{{ $m($p->cost) }}</td><td class="num">{{ $m($p->amount - $p->cost) }}</td></tr>
        @empty
            <tr><td colspan="5" class="muted center">{{ __('No sales yet') }}</td></tr>
        @endforelse
    </table></div>
    <p class="muted">{{ __('Product figures are before invoice discounts and tax.') }}</p>
</div>
@endsection
