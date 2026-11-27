@extends('layouts.app')
@section('title', __('New purchase'))
@section('content')
<div class="head"><h1>{{ __('New purchase') }}</h1></div>
<form class="card" method="post" action="{{ route('purchases.store') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="grid g3">
        <div><label for="supplier_id">{{ __('Supplier') }}</label><select id="supplier_id" name="supplier_id"><option value="">—</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
        <div><label for="purchased_at">{{ __('Date') }}</label><input id="purchased_at" type="date" name="purchased_at" required value="{{ old('purchased_at', today()->toDateString()) }}"></div>
        <div><label for="note">{{ __('Note') }}</label><input id="note" name="note" value="{{ old('note') }}"></div>
    </div>
    <p class="muted" style="margin-top:14px">{{ __('Quantity in kg, litres or pieces. Total is what you paid for the whole line.') }}</p>
    @php($rows = array_values((array) old('lines', [[]])) ?: [[]])
    <div id="purchase-rows">
        @foreach($rows as $n => $row)
            <div class="row entry-row">
                <select name="lines[{{ $n }}][target]" aria-label="{{ __('Item') }}">
                    <option value="">—</option>
                    <optgroup label="{{ __('Ingredients') }}">@foreach($ingredients as $i)<option value="ingredient:{{ $i->id }}" @selected(($row['target'] ?? '') === 'ingredient:'.$i->id)>{{ $i->name }} ({{ __('unit.'.$i->unit) }})</option>@endforeach</optgroup>
                    <optgroup label="{{ __('Products') }}">@foreach($products as $p)<option value="product:{{ $p->id }}" @selected(($row['target'] ?? '') === 'product:'.$p->id)>{{ $p->name }} ({{ __('unit.pc') }})</option>@endforeach</optgroup>
                </select>
                <input type="number" min="0.001" step="0.001" name="lines[{{ $n }}][quantity]" value="{{ $row['quantity'] ?? '' }}" placeholder="{{ __('Qty') }}">
                <input type="number" min="0" step="0.01" name="lines[{{ $n }}][total]" value="{{ $row['total'] ?? '' }}" placeholder="{{ __('Total') }}">
                <button type="button" class="btn" data-remove aria-label="{{ __('Delete') }}">✕</button>
            </div>
        @endforeach
    </div>
    <p><button type="button" class="btn" data-add-row="purchase-rows">+ {{ __('Add line') }}</button> <button class="btn primary">{{ __('Save') }}</button></p>
</form>
@endsection
@push('scripts')<script src="{{ asset('js/rows.js') }}"></script>@endpush
