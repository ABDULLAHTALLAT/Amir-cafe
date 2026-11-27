@extends('layouts.app')
@section('title', __('Purchases'))
@section('content')
<div class="head"><h1>PO-{{ str_pad($purchase->id, 5, '0', STR_PAD_LEFT) }}</h1><a class="btn" href="{{ route('purchases.index') }}">{{ __('Back') }}</a></div>
<div class="card">
    <p>{{ $purchase->purchased_at->format('Y-m-d') }} · {{ $purchase->supplier?->name ?? '—' }} · {{ $purchase->user->name }}</p>
    <p class="muted">{{ $purchase->note }}</p>
    <div class="table-wrap"><table>
        <thead><tr><th>{{ __('Item') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Total') }}</th></tr></thead>
        @foreach($purchase->items as $item)<tr><td>{{ $item->name }}</td><td>{{ App\Models\Ingredient::display($item->quantity, $item->unit) }}</td><td class="num">{{ App\Support\Money::format($item->total) }}</td></tr>@endforeach
    </table></div>
    <h2 style="margin-top:14px">{{ __('Total') }}: {{ App\Support\Money::format($purchase->total) }} {{ __('EGP') }}</h2>
</div>
@endsection
