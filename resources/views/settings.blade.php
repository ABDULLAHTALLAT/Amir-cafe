@extends('layouts.app')
@section('title', __('Settings'))
@section('content')
<div class="head"><h1>{{ __('Settings') }}</h1></div>
<form class="card" method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data">
    @csrf @method('put')
    <div class="grid g2">
        @foreach(['name_ar' => 'Arabic name', 'name_en' => 'English name', 'phone' => 'Phone number', 'address' => 'Address', 'footer' => 'Receipt footer message', 'tax_rate' => 'Tax rate %'] as $key => $label)
            <div><label for="{{ $key }}">{{ __($label) }}</label><input id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $shop[$key]) }}"></div>
        @endforeach
        <div><label for="logo">{{ __('Logo (PNG, JPG or WEBP up to 2MB)') }}</label><input id="logo" type="file" name="logo" accept=".png,.jpg,.jpeg,.webp"></div>
        <div><img src="{{ asset($shop['logo']) }}" alt="" style="max-height:90px"></div>
    </div>
    <div class="field" style="margin-top:14px"><label for="meta_description">{{ __('Meta description (search engines and link previews)') }}</label><textarea id="meta_description" name="meta_description" maxlength="200" rows="3">{{ old('meta_description', $shop['meta_description']) }}</textarea></div>
    <div class="check"><input id="ordering_enabled" type="checkbox" name="ordering_enabled" value="1" @checked($shop['ordering_enabled'] === '1')><label for="ordering_enabled">{{ __('Receive orders from the phone menu') }}</label></div>
    <div class="check"><input id="shifts_enabled" type="checkbox" name="shifts_enabled" value="1" @checked($shop['shifts_enabled'] === '1')><label for="shifts_enabled">{{ __('Link sales and drawer expenses to shifts') }}</label></div>
    <p style="margin-top:16px"><button class="btn primary">{{ __('Save') }}</button></p>
</form>
@endsection
