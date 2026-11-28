<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $shop['name'] }}</title>
    <meta name="description" content="{{ $shop['meta_description'] }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0a0c11">
    <link rel="icon" href="{{ asset($shop['mark']) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="auth">
    <div class="card">
        <img class="logo" src="{{ asset($shop['logo']) }}" alt="">
        <h1 class="center">{{ $shop['name'] }}</h1>
        @if($errors->any())<div class="alert bad" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
        @yield('content')
        <p class="center"><a href="{{ route('lang', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">{{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}</a></p>
    </div>
</div>
</body>
</html>
