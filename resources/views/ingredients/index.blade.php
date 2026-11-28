@extends('layouts.app')
@section('title', __('Ingredients'))
@section('content')
<div class="head"><h1>{{ __('Ingredients') }}</h1><a class="btn primary" href="{{ route('ingredients.create') }}">+ {{ __('Add ingredient') }}</a></div>
<p><b>{{ __('Stock value at cost') }}: {{ App\Support\Money::format($value) }} {{ __('EGP') }}</b></p>
<div class="tabs">
    <a class="btn" href="{{ route('ingredients.index') }}">{{ __('All') }}</a>
    @foreach(App\Models\Ingredient::KINDS as $kind)<a class="btn" href="{{ route('ingredients.index', ['kind' => $kind]) }}">{{ __('kind.'.$kind) }}</a>@endforeach
</div>
<div class="card"><div class="table-wrap"><table>
    <thead><tr><th>{{ __('Ingredient') }}</th><th>{{ __('Stock') }}</th><th>{{ __('Cost per kg, litre or piece') }}</th><th>{{ __('Stock movement') }}</th><th></th></tr></thead>
    @foreach($ingredients as $i)
        <tr>
            <td><b>{{ $i->name }}</b><div class="muted">{{ __('kind.'.$i->kind) }}</div></td>
            <td><span @class(['badge', 'bad' => $i->stock <= $i->low_stock_at])>{{ $i->displayStock() }}</span></td>
            <td class="num">{{ App\Support\Money::format($i->cost_per_unit) }}</td>
            <td><form class="row" method="post" action="{{ route('ingredients.adjust', $i) }}">
                @csrf
                <select name="type" aria-label="{{ __('Type') }}"><option value="waste">{{ __('Waste / damage') }}</option><option value="count">{{ __('Stock count (new balance)') }}</option></select>
                <input type="number" name="quantity" min="0" step="0.001" required placeholder="{{ __('unit.'.$i->unit) }}">
                <button class="btn">{{ __('Save') }}</button>
            </form></td>
            <td><div class="row" style="flex-wrap:nowrap"><a class="btn" href="{{ route('ingredients.edit', $i) }}">{{ __('Edit') }}</a>
                <form method="post" action="{{ route('ingredients.destroy', $i) }}" onsubmit="return confirm(@js(__('Delete this ingredient?')))">@csrf @method('delete')<button class="btn">{{ __('Delete') }}</button></form></div></td>
        </tr>
    @endforeach
</table></div><p class="muted">{{ __('To add stock you bought, use the Purchases screen.') }}</p></div>
<div class="card">
    <h2>{{ __('Latest ingredient movements') }}</h2>
    <div class="table-wrap"><table>
        @foreach($movements as $mv)
            <tr><td class="num">{{ $mv->created_at->format('m-d H:i') }}</td><td>{{ $mv->ingredient->name }}</td><td>{{ __('movement.'.$mv->type) }}</td><td class="num" dir="ltr">{{ $mv->quantity > 0 ? '+' : '' }}{{ $mv->quantity }} {{ $mv->ingredient->unit }}</td><td>{{ $mv->user?->name ?? '—' }}</td><td>{{ $mv->note }}</td></tr>
        @endforeach
    </table></div>
</div>
@endsection
