@extends('layouts.app')
@section('title', __('Coffee yield'))
@section('content')
<div class="head"><h1>🫘 {{ __('Coffee yield: cups per bean') }}</h1></div>
<x-range :from="$from" :to="$to" />
<div class="alert warn">{{ __('These numbers are theoretical, from the recipes. For the real number including waste, follow a bag in') }} <a href="{{ route('batches.index') }}"><u>{{ __('Bean bags') }}</u></a>.</div>
<div class="card row">
    <label for="kilos" style="margin:0">{{ __('Calculator: weight in kg') }}</label>
    <input id="kilos" type="number" min="0" step="0.25" value="1">
</div>
@foreach($beans as $bean)
    <div class="card">
        <div class="head">
            <h2 style="margin:0">{{ $bean->name }}</h2>
            <span>{{ __('In stock') }}: <b>{{ $bean->displayStock() }}</b> · {{ __('Used in period') }}: <b>{{ App\Models\Ingredient::display((int) ($used[$bean->id] ?? 0), $bean->unit) }}</b></span>
        </div>
        <div class="table-wrap"><table>
            <thead><tr><th>{{ __('Drink') }}</th><th>{{ __('Grams per cup') }}</th><th>{{ __('Cups from the calculator weight') }}</th><th>{{ __('Cups left from this bean') }}</th><th>{{ __('Cups sold in period') }}</th><th>{{ __('Bean cost per cup') }}</th></tr></thead>
            @forelse($bean->recipeItems->sortBy('product_id') as $r)
                <tr>
                    <td>{{ $r->product->name }}</td><td class="num">{{ $r->quantity }}</td>
                    <td class="num"><b data-grams="{{ $r->quantity }}">{{ intdiv(1000, $r->quantity) }}</b></td>
                    <td class="num">{{ intdiv(max(0, $bean->stock), $r->quantity) }}</td>
                    <td class="num">{{ $sold[$r->product_id] ?? 0 }}</td>
                    <td class="num">{{ App\Support\Money::format($bean->costOf($r->quantity)) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">{{ __('No drink uses this bean yet') }}</td></tr>
            @endforelse
        </table></div>
    </div>
@endforeach
<p class="muted">{{ __('Each row assumes the whole quantity goes to that drink only. Other ingredients such as milk can lower the real number.') }}</p>
@endsection
@push('scripts')<script src="{{ asset('js/yield.js') }}"></script>@endpush
