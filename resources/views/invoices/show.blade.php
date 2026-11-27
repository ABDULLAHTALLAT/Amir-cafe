@extends('layouts.app')
@section('title', $invoice->number)
@section('content')
<div class="head"><h1>{{ $invoice->number }}</h1><a class="btn" target="_blank" href="{{ route('invoices.receipt', $invoice) }}?ticket=1&print=1">☕ {{ __('Receipt with preparation ticket') }}</a><a class="btn primary" target="_blank" href="{{ route('invoices.receipt', $invoice) }}?print=1">🖨️ {{ __('Print') }}</a></div>
<div class="card">
    <p>{{ $invoice->created_at->format('Y-m-d h:i A') }} — {{ __('Cashier') }}: {{ $invoice->user->name }}</p>
    <p>{{ __('Customer') }}: {{ $invoice->customer_name ?: '—' }} {{ $invoice->customer_phone }}</p>
    @if($invoice->isVoid())<p><span class="badge bad">{{ __('Cancelled') }}</span> {{ $invoice->void_reason }}</p>@endif
    <div class="table-wrap"><table>
        <thead><tr><th>{{ __('Item') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Price') }}</th><th>{{ __('Total') }}</th></tr></thead>
        @foreach($invoice->items as $item)
            <tr><td>{{ $item->name }} @if($item->note)<small class="muted">({{ $item->note }})</small>@endif</td><td>{{ $item->quantity }}</td><td class="num">{{ App\Support\Money::format($item->price) }}</td><td class="num">{{ App\Support\Money::format($item->total) }}</td></tr>
        @endforeach
    </table></div>
    <h2 style="margin-top:14px">{{ __('Total') }}: {{ App\Support\Money::format($invoice->total) }} {{ __('EGP') }}</h2>
</div>
@if(auth()->user()->isAdmin() && ! $invoice->isVoid())
<form class="card row" method="post" action="{{ route('invoices.void', $invoice) }}" onsubmit="return confirm(@js(__('Cancel this invoice?')))">
    @csrf
    <input name="reason" required maxlength="200" placeholder="{{ __('Cancellation reason') }}">
    <button class="btn danger">{{ __('Cancel invoice') }}</button>
</form>
@endif
@endsection
