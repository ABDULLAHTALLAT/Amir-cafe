@php
    $ar = app()->getLocale() === 'ar';
    $active = $order->status === 'on_the_way';
    $destination = $order->lat !== null ? $order->lat.','.$order->lng : $order->address;
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('Delivery') }} {{ $order->number() }} — {{ $shop['name'] }}</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#ffffff">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
</head>
<body class="page">
<header class="hero">
    <img src="{{ asset($shop['mark_dark']) }}" alt="" width="60" height="60">
    <div class="name"><h1>🛵 {{ __('Delivery') }} {{ $order->number() }}</h1><p>{{ $shop['name'] }}</p></div>
</header>
<div class="track">
@if($active)
    <div class="panel">
        <h2>📍 {{ __('Share your location with the customer') }}</h2>
        <button type="button" class="primary" id="share">▶️ {{ __('Start sharing my location') }}</button>
        <p id="share-state" role="status">{{ __('Keep this page open and the screen on while you are on the way.') }}</p>
    </div>
    <div class="panel">
        <div class="person"><span class="face" aria-hidden="true">👤</span><div><b>{{ $order->customer_name }}</b><span dir="ltr">{{ $order->customer_phone }}</span></div></div>
        <div class="actions"><a class="primary" href="tel:{{ $order->customer_phone }}">📞 {{ __('Call') }}</a><a class="secondary" target="_blank" rel="noopener" href="https://wa.me/{{ App\Support\Phone::whatsapp((string) $order->customer_phone) }}">💬 {{ __('WhatsApp') }}</a></div>
        <p style="margin-top:14px">{{ $order->address }}</p>
        <div class="actions"><a class="secondary" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination={{ urlencode($destination) }}">🗺️ {{ __('Open directions') }}</a></div>
    </div>
    <div class="panel">
        <table>
            @foreach($order->items as $item)<tr><td>{{ $item->quantity }} × {{ $item->name }}</td><td>{{ App\Support\Money::format($item->price * $item->quantity) }}</td></tr>@endforeach
            <tr><td><b>{{ __('Total') }}@if($order->invoice) · {{ __(ucfirst($order->invoice->payment_method)) }}@endif</b></td><td><b>{{ App\Support\Money::format($order->total) }} {{ __('EGP') }}</b></td></tr>
        </table>
        @if($order->note)<p>📝 {{ $order->note }}</p>@endif
    </div>
    <form method="post" action="{{ route('driver.delivered', $order->driver_token) }}" onsubmit="return confirm(@js(__('Was the order handed to the customer?')))">
        @csrf<button class="primary" style="background:var(--ok)">✅ {{ __('Delivered to the customer') }}</button>
    </form>
    <script src="{{ asset('js/driver.js') }}" data-url="{{ route('driver.location', $order->driver_token, false) }}" data-csrf="{{ csrf_token() }}"
        data-on="{{ __('Your location is being shared') }}" data-failed="{{ __('Could not send the location. Check the internet.') }}"
        data-denied="{{ __('Allow location access in the browser, then try again.') }}" data-insecure="{{ __('Location sharing needs the site to be opened over https.') }}" data-ended="{{ __('This delivery has ended') }}"></script>
@else
    <div class="panel state"><span class="big-icon">✅</span><h2>{{ __('This delivery has ended') }}</h2></div>
@endif
</div>
</body>
</html>
