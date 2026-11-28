@extends('layouts.app')
@section('title', __('Actual stock count'))
@section('content')
@php
    $q = fn (int $value, $i) => App\Models\Ingredient::display($value, $i->unit);
    $m = fn (int $value) => App\Support\Money::format($value);
@endphp
<div class="head"><h1>⚖️ {{ __('Actual stock count') }}</h1><button class="btn" onclick="window.print()">🖨️ {{ __('Print') }}</button></div>
<x-range :from="$from" :to="$to" />
<div class="grid g3">
    <x-stat :label="__('Cost of ingredients sold')" :value="$m((int) collect($ledger)->sum('sold_value'))" />
    <x-stat :label="__('Ingredient waste')" :value="$m((int) collect($ledger)->sum('waste_value'))" />
    <x-stat :label="__('Count difference value')" :value="$m((int) collect($ledger)->sum('difference_value'))" :hint="__('A negative number is a shortage')" />
</div>
<div class="card" style="margin-top:16px"><div class="table-wrap"><table>
    <thead><tr><th>{{ __('Ingredient') }}</th><th>{{ __('Opening balance') }}</th><th>{{ __('Added') }}</th><th>{{ __('Used in sales') }}</th><th>{{ __('Waste / damage') }}</th><th>{{ __('Count difference') }}</th><th>{{ __('Closing balance') }}</th></tr></thead>
    @foreach($ledger as $row)
        @continue(! $row['opening'] && ! $row['added'] && ! $row['sold'] && ! $row['waste'] && ! $row['difference'])
        <tr>
            <td><b>{{ $row['ingredient']->name }}</b><div class="muted">{{ __('kind.'.$row['ingredient']->kind) }}</div></td>
            <td class="num">{{ $q($row['opening'], $row['ingredient']) }}</td>
            <td class="num">{{ $q($row['added'], $row['ingredient']) }}</td>
            <td class="num">{{ $q($row['sold'], $row['ingredient']) }}</td>
            <td class="num">{{ $q($row['waste'], $row['ingredient']) }}</td>
            <td class="num">@if($row['difference'])<span @class(['badge', 'bad' => $row['difference'] < 0])><bdi>{{ $q($row['difference'], $row['ingredient']) }}</bdi></span>@else — @endif</td>
            <td class="num"><b>{{ $q($row['closing'], $row['ingredient']) }}</b></td>
        </tr>
    @endforeach
</table></div></div>
<p class="muted">{{ __('To find the real difference, weigh what you have and enter it in Ingredients as a stock count.') }}</p>
@endsection
