<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ $shop['name'] }}</title>
    <link rel="icon" href="{{ asset($shop['logo']) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="app">
    <aside class="side">
        <div class="brand"><img src="{{ asset($shop['logo']) }}" alt=""><span>{{ $shop['name'] }}</span></div>
        <nav>
            @include('layouts.nav')
        </nav>
        <div class="foot">
            <span>{{ auth()->user()->name }}</span>
            <a class="btn" href="{{ route('lang', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">{{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="btn block">{{ __('Log out') }}</button></form>
        </div>
    </aside>
    <main class="main">
        @if(session('ok'))<div class="alert" role="status">{{ session('ok') }}</div>@endif
        @if($errors->any())<div class="alert bad" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
        @yield('content')
    </main>
</div>
@stack('scripts')
</body>
</html>
