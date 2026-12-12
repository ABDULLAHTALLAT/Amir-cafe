@php($ar = app()->getLocale() === 'ar')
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
    <div class="name"><h1>{{ $customer->name }}</h1><p dir="ltr">{{ $customer->phone }}</p></div>
    <a class="pill" href="{{ route('lang', $ar ? 'en' : 'ar') }}">{{ $ar ? 'EN' : 'ع' }}</a>
</header>
<div class="track">
    <a class="primary" href="{{ route('menu') }}" style="margin-bottom:12px">☕ {{ __('Order from the menu') }}</a>
    <div class="panel">
        <h2>{{ __('My orders') }}</h2>
        @forelse($orders as $order)
            <a class="order-link" href="{{ route('order.track', $order->tracking) }}">
                <span>{{ $order->number() }} · {{ __('order.'.$order->order_type) }}<small>{{ $order->created_at->format('Y-m-d h:i A') }} · {{ App\Support\Money::format($order->total) }} {{ __('EGP') }}</small></span>
                <em>{{ __($order->statusKey($order->status)) }}</em>
            </a>
        @empty
            <p>{{ __('No orders yet') }}</p>
        @endforelse
    </div>
    <form method="post" action="{{ route('account.logout') }}">@csrf<button class="clear">{{ __('Log out') }}</button></form>
</div>
</body>
</html>
