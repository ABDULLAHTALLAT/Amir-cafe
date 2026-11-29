@extends('layouts.app')
@section('title', __($product->exists ? 'Edit product' : 'Add product'))
@section('content')
<div class="head"><h1>{{ __($product->exists ? 'Edit product' : 'Add product') }}</h1></div>
<form class="card" method="post" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" enctype="multipart/form-data">
    @csrf
    @if($product->exists) @method('put') @endif
    <div class="grid g2">
        <div><label for="name_ar">{{ __('Arabic name') }}</label><input id="name_ar" name="name_ar" required value="{{ old('name_ar', $product->name_ar) }}"></div>
        <div><label for="name_en">{{ __('English name') }}</label><input id="name_en" name="name_en" required value="{{ old('name_en', $product->name_en) }}"></div>
        <div><label for="category_id">{{ __('Category') }}</label><select id="category_id" name="category_id" required>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label for="image">{{ __('Product picture (JPG, PNG or WEBP up to 3MB)') }}</label>
            <div class="row" style="flex-wrap:nowrap"><img class="thumb large" src="{{ $product->imageUrl() }}" alt=""><input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></div></div>
        <div><label for="price">{{ __('Selling price') }}</label><input id="price" type="number" step="0.01" min="0" name="price" required value="{{ old('price', $product->exists ? $product->price / 100 : '') }}"></div>
        <div><label for="cost">{{ __('Cost') }}</label><input id="cost" type="number" step="0.01" min="0" name="cost" value="{{ old('cost', $product->exists ? $product->cost / 100 : '') }}"></div>
        <div><label for="low_stock_at">{{ __('Alert when stock reaches') }}</label><input id="low_stock_at" type="number" min="0" name="low_stock_at" required value="{{ old('low_stock_at', $product->low_stock_at) }}"></div>
        @unless($product->exists)<div><label for="opening_stock">{{ __('Opening stock') }}</label><input id="opening_stock" type="number" min="0" name="opening_stock" value="{{ old('opening_stock', 0) }}"></div>@endunless
    </div>
    <div class="grid g2" style="margin-top:14px">
        <div><label for="description_ar">{{ __('Arabic description (shown on the menu)') }}</label><textarea id="description_ar" name="description_ar" maxlength="300" rows="2">{{ old('description_ar', $product->description_ar) }}</textarea></div>
        <div><label for="description_en">{{ __('English description') }}</label><textarea id="description_en" name="description_en" maxlength="300" rows="2" dir="ltr">{{ old('description_en', $product->description_en) }}</textarea></div>
    </div>
    @include('products.recipe')
    <div class="check" style="margin-top:14px"><input id="track_stock" type="checkbox" name="track_stock" value="1" @checked($errors->any() ? old('track_stock') : $product->track_stock)><label for="track_stock">{{ __('Track stock') }}</label></div>
    <div class="check" style="margin:8px 0 16px"><input id="is_active" type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $product->is_active)><label for="is_active">{{ __('Show in cashier') }}</label></div>
    <button class="btn primary">{{ __('Save') }}</button> <a class="btn" href="{{ route('products.index') }}">{{ __('Back') }}</a>
</form>
@endsection
