@php
    $rows = old('recipe', $product->recipe->map(fn ($r) => ['ingredient_id' => $r->ingredient_id, 'quantity' => $r->quantity])->all());
    $rows = array_values((array) $rows) ?: [['ingredient_id' => '', 'quantity' => '']];
@endphp
<fieldset class="recipe">
    <legend>{{ __('Recipe: what one cup uses') }}</legend>
    <p class="muted">{{ __('Grams, millilitres or pieces per cup. A product with a recipe takes its stock and cost from it.') }}</p>
    <div id="recipe-rows">
        @foreach($rows as $n => $row)
            <div class="row recipe-row">
                <select name="recipe[{{ $n }}][ingredient_id]" aria-label="{{ __('Ingredient') }}">
                    <option value="">—</option>
                    @foreach($ingredients as $i)<option value="{{ $i->id }}" @selected(($row['ingredient_id'] ?? '') == $i->id)>{{ $i->name }} ({{ __('unit.base.'.$i->unit) }})</option>@endforeach
                </select>
                <input type="number" min="1" step="1" name="recipe[{{ $n }}][quantity]" value="{{ $row['quantity'] ?? '' }}" placeholder="{{ __('Quantity per cup') }}">
                <button type="button" class="btn" data-remove aria-label="{{ __('Delete') }}">✕</button>
            </div>
        @endforeach
    </div>
    <button type="button" class="btn" data-add-row="recipe-rows">+ {{ __('Add ingredient') }}</button>
</fieldset>
@push('scripts')<script src="{{ asset('js/rows.js') }}"></script>@endpush
