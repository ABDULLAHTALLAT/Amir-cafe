@php
    $ar = app()->getLocale() === 'ar';
    $steps = $order->steps();
    $current = array_search($order->status, $steps, true);
    $delivery = $order->order_type === 'delivery';
    $initial = [
        'status' => $order->status, 'label' => __($order->statusKey($order->status)), 'reason' => $order->reject_reason,
        'timing' => $order->timing(), 'eta' => $order->etaMinutes(), 'driver' => $order->driver(),
    ];
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('Your order') }} {{ $order->number() }} — {{ $shop['name'] }}</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" href="{{ asset($shop['mark_dark']) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    @if($delivery)<link rel="stylesheet" href="{{ asset('lib/leaflet/leaflet.css') }}">@endif
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
</head>
<body class="page">
<header class="hero">
    <img src="{{ asset($shop['mark_dark']) }}" alt="" width="60" height="60">
    <div class="name"><h1>{{ $shop['name'] }}</h1><p>{{ __('Your order') }} {{ $order->number() }}</p></div>
    <a class="pill" href="{{ route('lang', $ar ? 'en' : 'ar') }}">{{ $ar ? 'EN' : 'ع' }}</a>
</header>
<div class="notice" id="notice" role="alert" hidden></div>
<div class="track">
    <div class="panel state" id="state" data-state="{{ $order->status }}" aria-live="polite">
        <span class="big-icon" id="icon"></span>
        <div id="eta-box" hidden><span class="eta-label" id="eta-label">{{ __('Expected arrival in') }}</span><span class="eta" id="eta"></span></div>
        <h2 id="label">{{ __($order->statusKey($order->status)) }}</h2>
        <p>{{ __('order.'.$order->order_type) }}@if($order->table_number) · {{ __('Table') }} {{ $order->table_number }}@endif</p>
        <p id="reason" @if(! $order->reject_reason) hidden @endif>{{ $order->reject_reason }}</p>
        <div class="progress" id="progress" aria-hidden="true" @if($current === false) hidden @endif>
            @foreach($steps as $step)<i><b></b></i>@endforeach
        </div>
    </div>

    @if($delivery)
        <div class="panel" id="rider" hidden>
            <h2>🛵 {{ __('Where is your order?') }}</h2>
            <div class="map tall" id="map"></div>
            <p id="position-note"></p>
            <div class="person"><span class="face" aria-hidden="true">🧑</span><div><b id="driver-name"></b><span id="driver-phone" dir="ltr"></span></div></div>
            <div class="actions"><a class="primary" id="call" href="#">📞 {{ __('Call') }}</a><a class="secondary" id="whatsapp" href="#" target="_blank" rel="noopener">💬 {{ __('WhatsApp') }}</a></div>
        </div>
    @endif

    <div class="panel" id="timeline-box" @if($current === false) hidden @endif>
        <ol class="timeline">
            @foreach($steps as $i => $step)
                <li data-step="{{ $step }}" @class(['done' => $current !== false && $i <= $current, 'now' => $i === $current])>{{ __($order->statusKey($step)) }}</li>
            @endforeach
        </ol>
    </div>
    <div class="panel">
        <button type="button" class="primary" id="enable">🔔 {{ __('Notify me with sound') }}</button>
        <p>{{ __('Keep this page open to receive updates.') }}</p>
    </div>
    <div class="panel">
        @if($delivery && $order->address)<p>📍 {{ $order->address }}</p>@endif
        <table>
            @foreach($order->items as $item)
                <tr><td>{{ $item->quantity }} × {{ $item->name }}@if($item->note)<br><small>{{ $item->note }}</small>@endif</td><td>{{ App\Support\Money::format($item->price * $item->quantity) }}</td></tr>
            @endforeach
            @if($order->tax)<tr><td>{{ __('Tax') }}</td><td>{{ App\Support\Money::format($order->tax) }}</td></tr>@endif
            <tr><td><b>{{ __('Total') }}</b></td><td><b>{{ App\Support\Money::format($order->total) }} {{ __('EGP') }}</b></td></tr>
        </table>
    </div>
    <a class="clear" href="{{ route('menu') }}">{{ __('Back to the menu') }}</a>
</div>

<script type="application/json" id="track-data">{!! json_encode([
    'order' => $initial,
    'statusUrl' => route('order.status', $order->tracking, false),
    'type' => $order->order_type,
    'steps' => $steps,
    'home' => $order->lat !== null ? [$order->lat, $order->lng] : null,
    'cafe' => $shop['shop_lat'] !== '' ? [(float) $shop['shop_lat'], (float) $shop['shop_lng']] : null,
    'text' => [
        'sound' => __('Sound is on'), 'minutes' => __('minutes'), 'late' => __('A little longer than expected'),
        'expected' => __('Expected arrival in'), 'readyIn' => __('Ready in'),
        'noPosition' => __('Waiting for the delivery person to share the location'),
        'updated' => __('Location updated just now'), 'old' => __('Last location received :minutes minutes ago'),
        'away' => __('About :distance km from you in a straight line'),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@if($delivery)
<script src="{{ asset('lib/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('js/maps.js') }}"></script>
@endif
<script src="{{ asset('js/track.js') }}"></script>
</body>
</html>
