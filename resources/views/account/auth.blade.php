@php
    $ar = app()->getLocale() === 'ar';
    // After a failed sign-in, open that form again.
    $signIn = $errors->any() && old('name') === null;
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('My account') }} — {{ $shop['name'] }}</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" href="{{ asset($shop['mark_dark']) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
</head>
<body class="page">
<header class="hero">
    <img src="{{ asset($shop['mark_dark']) }}" alt="" width="60" height="60">
    <div class="name"><h1>{{ $shop['name'] }}</h1><p>{{ __('Sign in to order and follow your orders') }}</p></div>
    <a class="pill" href="{{ route('lang', $ar ? 'en' : 'ar') }}">{{ $ar ? 'EN' : 'ع' }}</a>
</header>
<div class="track">
    @if($errors->any())<div class="panel error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

    <details class="panel" name="auth" @if(! $signIn) open @endif>
        <summary>{{ __('New account') }}</summary>
        <form method="post" action="{{ route('account.register') }}">
            @csrf <input type="hidden" name="next" value="{{ old('next', $next) }}">
            <label>{{ __('Your name') }}<input name="name" required minlength="2" maxlength="100" autocomplete="name" value="{{ old('name') }}"></label>
            <label>{{ __('Phone number') }}<input name="phone" required type="tel" maxlength="20" autocomplete="tel" dir="ltr" placeholder="01xxxxxxxxx" value="{{ old('name') !== null ? old('phone') : '' }}"></label>
            <label>{{ __('Password (6 characters or more)') }}<input name="password" required type="password" minlength="6" maxlength="100" autocomplete="new-password"></label>
            <button class="primary">{{ __('Create account') }}</button>
        </form>
    </details>

    <details class="panel" name="auth" @if($signIn) open @endif>
        <summary>{{ __('I already have an account') }}</summary>
        <form method="post" action="{{ route('account.login') }}">
            @csrf <input type="hidden" name="next" value="{{ old('next', $next) }}">
            <label>{{ __('Phone number') }}<input name="phone" required type="tel" maxlength="20" autocomplete="tel" dir="ltr" value="{{ old('name') === null ? old('phone') : '' }}"></label>
            <label>{{ __('Password') }}<input name="password" required type="password" maxlength="100" autocomplete="current-password"></label>
            <button class="primary">{{ __('Sign in') }}</button>
        </form>
        <p>{{ __('Forgot your password? Ask the café to set a new one.') }}</p>
    </details>
    <a class="clear" href="{{ route('menu') }}">{{ __('Back to the menu') }}</a>
</div>
</body>
</html>
