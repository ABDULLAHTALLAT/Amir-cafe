@extends('layouts.app')
@section('title', __('Inventory'))
@section('content')
<div class="head"><h1>{{ __('Inventory') }}</h1><b>{{ __('Stock value at cost') }}: {{ App\Support\Money::format($value) }} {{ __('EGP') }}</b></div>
<div class="card"><div class="table-wrap"><table>
    <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Stock') }}</th><th>{{ __('Stock movement') }}</th></tr></thead>
    @foreach($products as $p)
        <tr>
            <td><div class="named"><img class="thumb" src="{{ $p->imageUrl() }}" alt="" loading="lazy"><b>{{ $p->name }}</b></div></td>
            <td><span @class(['badge', 'bad' => $p->stock <= $p->low_stock_at])>{{ $p->stock }}</span></td>
            <td><form class="row" method="post" action="{{ route('inventory.adjust', $p) }}">
                @csrf
                <select name="type" aria-label="{{ __('Type') }}"><option value="purchase">{{ __('Add purchase') }}</option><option value="waste">{{ __('Waste / damage') }}</option><option value="count">{{ __('Stock count (new balance)') }}</option></select>
                <input type="number" name="quantity" min="0" required placeholder="{{ __('Qty') }}">
                <input name="note" maxlength="200" placeholder="{{ __('Note') }}">
                <button class="btn primary">{{ __('Save') }}</button>
            </form></td>
        </tr>
    @endforeach
</table></div></div>
<div class="card">
    <h2>{{ __('Latest 50 movements') }}</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Product') }}</th><th>{{ __('Type') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Balance') }}</th><th>{{ __('User') }}</th><th>{{ __('Note') }}</th></tr></thead>
        @foreach($movements as $mv)
            <tr><td class="num">{{ $mv->created_at->format('m-d H:i') }}</td><td>{{ $mv->product->name }}</td><td>{{ __('movement.'.$mv->type) }}</td><td class="num" dir="ltr">{{ $mv->quantity > 0 ? '+' : '' }}{{ $mv->quantity }}</td><td>{{ $mv->balance_after }}</td><td>{{ $mv->user?->name ?? '—' }}</td><td>{{ $mv->note }}</td></tr>
        @endforeach
    </table></div>
</div>
@endsection
