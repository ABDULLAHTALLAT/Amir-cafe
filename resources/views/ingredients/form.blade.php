@extends('layouts.app')
@section('title', __($ingredient->exists ? 'Edit ingredient' : 'Add ingredient'))
@section('content')
<div class="head"><h1>{{ __($ingredient->exists ? 'Edit ingredient' : 'Add ingredient') }}</h1></div>
<form class="card" method="post" action="{{ $ingredient->exists ? route('ingredients.update', $ingredient) : route('ingredients.store') }}">
    @csrf
    @if($ingredient->exists) @method('put') @endif
    <div class="grid g2">
        <div><label for="name_ar">{{ __('Arabic name') }}</label><input id="name_ar" name="name_ar" required value="{{ old('name_ar', $ingredient->name_ar) }}"></div>
        <div><label for="name_en">{{ __('English name') }}</label><input id="name_en" name="name_en" required value="{{ old('name_en', $ingredient->name_en) }}"></div>
        <div><label for="kind">{{ __('Type') }}</label><select id="kind" name="kind">@foreach(App\Models\Ingredient::KINDS as $k)<option value="{{ $k }}" @selected(old('kind', $ingredient->kind) === $k)>{{ __('kind.'.$k) }}</option>@endforeach</select></div>
        <div><label for="unit">{{ __('Unit') }}</label><select id="unit" name="unit" @disabled($ingredient->exists)>@foreach(App\Models\Ingredient::UNITS as $u)<option value="{{ $u }}" @selected(old('unit', $ingredient->unit) === $u)>{{ __('unit.'.$u) }}</option>@endforeach</select></div>
        <div><label for="cost_per_unit">{{ __('Cost per kg, litre or piece') }}</label><input id="cost_per_unit" type="number" min="0" step="0.01" name="cost_per_unit" required value="{{ old('cost_per_unit', $ingredient->exists ? $ingredient->cost_per_unit / 100 : '') }}"></div>
        <div><label for="low_stock_at">{{ __('Alert when stock reaches') }} ({{ __('kg, litre or piece') }})</label><input id="low_stock_at" type="number" min="0" step="0.001" name="low_stock_at" required value="{{ old('low_stock_at', $ingredient->exists ? $ingredient->low_stock_at / $ingredient->factor() : 1) }}"></div>
        @unless($ingredient->exists)<div><label for="opening_stock">{{ __('Opening stock') }} ({{ __('kg, litre or piece') }})</label><input id="opening_stock" type="number" min="0" step="0.001" name="opening_stock" value="{{ old('opening_stock', 0) }}"></div>@endunless
    </div>
    <p style="margin-top:16px"><button class="btn primary">{{ __('Save') }}</button> <a class="btn" href="{{ route('ingredients.index') }}">{{ __('Back') }}</a></p>
</form>
@endsection
