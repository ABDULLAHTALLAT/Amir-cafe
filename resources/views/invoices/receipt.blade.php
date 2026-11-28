<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<title>{{ $invoice->number }}</title>
<link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
<style>
    @page{margin:0;size:80mm auto}
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Cairo',Tahoma,Arial,sans-serif;color:#000;background:#eee;font-size:12px;line-height:1.55}
    .paper{width:80mm;background:#fff;margin:12px auto;padding:5mm 4mm}
    .c{text-align:center}
    .logo{width:30mm;height:30mm;object-fit:contain}
    h1{font-size:17px}
    hr{border:0;border-top:1px dashed #000;margin:6px 0}
    table{width:100%;border-collapse:collapse}
    th,td{padding:2px 0;text-align:start;vertical-align:top}
    th{border-bottom:1px solid #000}
    .n{text-align:end;white-space:nowrap;font-variant-numeric:tabular-nums}
    .total td{font-size:16px;font-weight:700;border-top:1px solid #000;padding-top:4px}
    .void{border:2px solid #000;font-weight:700;font-size:15px;margin:6px 0}
    .actions{text-align:center;margin:12px}
    button{font:inherit;padding:10px 24px;cursor:pointer}
    .ticket{break-before:page;page-break-before:always}.ticket td{font-size:15px;font-weight:700;padding:4px 0}
    @media print{body{background:#fff}.paper{margin:0;width:100%;max-width:80mm}.actions{display:none}}
</style>
</head>
<body>
@php($m = fn ($v) => App\Support\Money::format($v))
<div class="paper">
    <div class="c">
        <img class="logo" src="{{ asset($shop['print_logo']) }}" alt="">
        <h1>{{ $shop['name'] }}</h1>
        @if($shop['address'])<div>{{ $shop['address'] }}</div>@endif
        @if($shop['phone'])<div dir="ltr">{{ $shop['phone'] }}</div>@endif
    </div>
    @if($invoice->isVoid())<div class="c void">{{ __('Cancelled') }}</div>@endif
    <hr>
    <table>
        <tr><td>{{ __('Invoice') }}</td><td class="n" dir="ltr">{{ $invoice->number }}</td></tr>
        <tr><td>{{ __('Date') }}</td><td class="n" dir="ltr">{{ $invoice->created_at->format('Y-m-d h:i A') }}</td></tr>
        <tr><td>{{ __('Cashier') }}</td><td class="n">{{ $invoice->user->name }}</td></tr>
        <tr><td>{{ __('Order type') }}</td><td class="n">{{ __('order.'.$invoice->order_type) }}@if($invoice->table_number) — {{ $invoice->table_number }}@endif</td></tr>
        @if($invoice->customer_name)<tr><td>{{ __('Customer') }}</td><td class="n">{{ $invoice->customer_name }}</td></tr>@endif
        @if($invoice->customer_phone)<tr><td>{{ __('Phone number') }}</td><td class="n" dir="ltr">{{ $invoice->customer_phone }}</td></tr>@endif
    </table>
    <hr>
    <table>
        <thead><tr><th>{{ __('Item') }}</th><th class="n">{{ __('Qty') }}</th><th class="n">{{ __('Price') }}</th><th class="n">{{ __('Total') }}</th></tr></thead>
        <tbody>
        @foreach($invoice->items as $item)
            <tr><td>{{ $item->name }}</td><td class="n">{{ $item->quantity }}</td><td class="n">{{ $m($item->price) }}</td><td class="n">{{ $m($item->total) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <hr>
    <table>
        <tr><td>{{ __('Subtotal') }}</td><td class="n">{{ $m($invoice->subtotal) }}</td></tr>
        @if($invoice->discount)<tr><td>{{ __('Discount') }}</td><td class="n">- {{ $m($invoice->discount) }}</td></tr>@endif
        @if($invoice->tax)<tr><td>{{ __('Tax') }} ({{ $invoice->tax_rate }}%)</td><td class="n">{{ $m($invoice->tax) }}</td></tr>@endif
        <tr class="total"><td>{{ __('Total') }}</td><td class="n">{{ $m($invoice->total) }} {{ __('EGP') }}</td></tr>
        <tr><td>{{ __('Payment') }}</td><td class="n">{{ __(ucfirst($invoice->payment_method)) }}</td></tr>
        @if($invoice->payment_method === 'cash')
            <tr><td>{{ __('Paid') }}</td><td class="n">{{ $m($invoice->paid) }}</td></tr>
            <tr><td>{{ __('Change') }}</td><td class="n">{{ $m($invoice->change_due) }}</td></tr>
        @endif
    </table>
    <hr>
    <div class="c">{{ $shop['footer'] }}</div>
</div>
@if(request()->boolean('ticket'))
    @include('invoices.ticket')
@endif
<div class="actions"><button onclick="window.print()">🖨️ {{ __('Print') }}</button></div>
@if(request()->boolean('print'))<script>window.addEventListener('load', () => window.print());</script>@endif
</body>
</html>
