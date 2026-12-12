@php
    $ar = app()->getLocale() === 'ar';
    $currency = __('EGP');
    $ordering = $shop['ordering_enabled'] === '1';
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('Menu') }} — {{ $shop['name'] }}</title>
    <meta name="description" content="{{ $shop['meta_description'] }}">
    <meta name="theme-color" content="#ffffff">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ __('Menu') }} — {{ $shop['name'] }}">
    <meta property="og:description" content="{{ $shop['meta_description'] }}">
    <meta property="og:image" content="{{ asset($shop['logo_dark']) }}">
    <meta property="og:url" content="{{ route('menu') }}">
    <link rel="icon" href="{{ asset($shop['mark_dark']) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    @if($ordering && $customer)<link rel="stylesheet" href="{{ asset('lib/leaflet/leaflet.css') }}">@endif
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
</head>
<body>
<header class="hero">
    <img src="{{ asset($shop['mark_dark']) }}" alt="" width="64" height="64">
    <div class="name">
        <h1>{{ $shop['name'] }}</h1>
        @if($shop['address'])<p>{{ $shop['address'] }}</p>@endif
        @if($shop['phone'])<p><a href="tel:{{ $shop['phone'] }}" dir="ltr">{{ $shop['phone'] }}</a></p>@endif
    </div>
    @if($ordering)<a class="pill account" href="{{ route('account') }}">👤 {{ $customer ? __('My account') : __('Sign in') }}</a>@endif
    <a class="pill" href="{{ route('lang', $ar ? 'en' : 'ar') }}">{{ $ar ? 'EN' : 'ع' }}</a>
</header>
<a class="current" id="current" href="#" hidden>🛵 <span>{{ __('Follow your current order') }}</span> <b>←</b></a>
<div class="search"><input id="search" type="search" placeholder="{{ __('Search the menu') }}" aria-label="{{ __('Search') }}"></div>

<nav class="chips" aria-label="{{ __('Category') }}">
    @foreach($sections as $s)<a href="#section-{{ $s['id'] }}">{{ $ar ? $s['name_ar'] : $s['name_en'] }}</a>@endforeach
</nav>

<main>
    @foreach($sections as $s)
        <section id="section-{{ $s['id'] }}">
            <h2><span>{{ $ar ? $s['name_ar'] : $s['name_en'] }}</span><small>{{ $ar ? $s['name_en'] : $s['name_ar'] }}</small></h2>
            <div class="dishes">
                @foreach($s['dishes'] as $key => $dish)
                    @php($name = $ar ? $dish['name_ar'] : $dish['name_en'])
                    <article class="dish" data-dish="{{ $s['id'] }}-{{ $key }}" data-search="{{ mb_strtolower($dish['name_ar'].' '.$dish['name_en']) }}"
                             data-name="{{ $name }}" data-description="{{ $dish['description'] }}" data-contains="{{ implode($ar ? '، ' : ', ', $dish['contains']) }}">
                        <button type="button" class="open" aria-label="{{ __('Details') }}: {{ $name }}">
                            <img src="{{ $dish['image'] }}" alt="{{ $name }}" loading="lazy" width="104" height="104">
                        </button>
                        <div class="info">
                            <button type="button" class="open title"><h3>{{ $name }}</h3><p>{{ $dish['description'] ?: ($ar ? $dish['name_en'] : $dish['name_ar']) }}</p></button>
                            @foreach($dish['options'] as $option)
                                @php($size = $option['size'] ? __('size.'.$option['size']) : '')
                                <div class="option">
                                    <span>{{ $size }}</span><i></i><b>{{ App\Support\Money::format($option['price']) }} <small>{{ $currency }}</small></b>
                                    @if($option['available'])
                                        <span class="control" data-control="{{ $option['id'] }}"><button type="button" class="plus" data-add="{{ $option['id'] }}" aria-label="{{ __('Add') }} {{ $name }} {{ $size }}">+</button></span>
                                    @else
                                        <em>{{ __('Not available now') }}</em>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach
    <p class="nothing" id="nothing" hidden>{{ __('Nothing matches your search') }}</p>
</main>

<footer>
    @if((float) $shop['tax_rate'] > 0)<p>{{ __('Prices do not include tax') }} ({{ (float) $shop['tax_rate'] }}%)</p>@endif
    <p>{{ $shop['footer'] }}</p>
</footer>

<button type="button" class="bar" id="bar" hidden><span><b id="count">0</b> {{ __('View cart') }}</span><b><span id="bar-total">0.00</span> {{ $currency }}</b></button>

<dialog id="detail">
    <button type="button" class="x" data-close aria-label="{{ __('Back') }}">✕</button>
    <img id="d-image" alt="">
    <h2 id="d-name"></h2>
    <p id="d-description"></p>
    <p id="d-contains-box"><b>{{ __('Contains') }}:</b> <span id="d-contains"></span></p>
    <div class="sizes" id="d-sizes"></div>
    <input id="d-note" maxlength="150" placeholder="{{ __('Note (e.g. less sugar)') }}">
    <div class="detail-actions">
        <div class="stepper big"><button type="button" id="d-minus">−</button><b id="d-quantity">1</b><button type="button" id="d-plus">+</button></div>
        <button type="button" class="primary" id="d-add"></button>
    </div>
</dialog>

<dialog id="sheet">
    <button type="button" class="x" data-close aria-label="{{ __('Back') }}">✕</button>
    <h2>{{ __('Your cart') }}</h2>
    @unless($ordering)<p>{{ __('Show this list to the waiter to order.') }}</p>@endunless
    <ul id="picked"></ul>
    <div class="sum"><span>{{ __('Subtotal') }}</span><span><span id="subtotal">0.00</span> {{ $currency }}</span></div>
    @if((float) $shop['tax_rate'] > 0)<div class="sum"><span>{{ __('Tax') }} ({{ (float) $shop['tax_rate'] }}%)</span><span><span id="tax">0.00</span> {{ $currency }}</span></div>@endif
    <div class="sum grand"><span>{{ __('Total') }}</span><b><span id="total">0.00</span> {{ $currency }}</b></div>
    @if($ordering)
    <form id="checkout" novalidate>
        @if($customer)
            <div class="who"><span aria-hidden="true">👤</span><div><b>{{ $customer->name }}</b><span dir="ltr">{{ $customer->phone }}</span></div></div>
            <h3>{{ __('How do you want your order?') }}</h3>
            <div class="types">
                <button type="button" data-type="dine_in" class="on">🍽️ {{ __('order.dine_in') }}</button>
                <button type="button" data-type="takeaway">🥤 {{ __('order.takeaway') }}</button>
                <button type="button" data-type="delivery">🛵 {{ __('order.delivery') }}</button>
            </div>
            <label data-for="dine_in">{{ __('Table number') }}<input id="table_number" maxlength="20" inputmode="numeric"></label>
            <div data-for="delivery">
                <label>{{ __('Delivery address') }}<input id="address" maxlength="200" autocomplete="street-address" value="{{ $customer->address }}"></label>
                <h3>📍 {{ __('Where should we bring it?') }}</h3>
                <p>{{ __('Tap the map on your door, so the delivery person finds you.') }}</p>
                <button type="button" class="secondary" id="locate">🎯 {{ __('Use my current location') }}</button>
                <div class="map" id="picker"></div>
                <input type="hidden" id="lat" value="{{ $customer->lat }}">
                <input type="hidden" id="lng" value="{{ $customer->lng }}">
            </div>
            <label>{{ __('Order note') }}<input id="order_note" maxlength="200"></label>
            <p class="pay-note">{{ __('You pay at the café or when the order arrives.') }}</p>
            <p class="error" id="error" role="alert" hidden></p>
            <button type="submit" class="primary" id="send">{{ __('Send order') }}</button>
        @else
            <p class="pay-note">{{ __('Create an account or sign in to send your order. Your cart stays as it is.') }}</p>
            <a class="primary" href="{{ route('account', ['next' => 'cart']) }}">{{ __('Continue to order') }}</a>
        @endif
    </form>
    @endif
    <button type="button" class="clear" id="clear">{{ __('Empty the cart') }}</button>
</dialog>

<script type="application/json" id="menu-data">{!! json_encode([
    'items' => $items,
    'taxRate' => (float) $shop['tax_rate'],
    'orderUrl' => route('order.store', [], false),
    'canOrder' => $ordering && $customer !== null,
    'mapCenter' => $shop['shop_lat'] !== '' ? [(float) $shop['shop_lat'], (float) $shop['shop_lng']] : [30.0444, 31.2357],
    'csrf' => csrf_token(),
    'text' => [
        'currency' => $currency, 'addToCart' => __('Add to cart'), 'update' => __('Update cart'), 'remove' => __('Remove from cart'),
        'failed' => __('Could not send the order. Check the connection and try again.'),
        'expired' => __('Please refresh the page and try again.'), 'wait' => __('Please wait a minute and try again.'),
        'sending' => __('Sending...'),
        'noLocation' => __('We could not read your location. Tap the map instead.'),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@if($ordering && $customer)
<script src="{{ asset('lib/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('js/maps.js') }}"></script>
@endif
<script src="{{ asset('js/menu.js') }}"></script>
</body>
</html>
