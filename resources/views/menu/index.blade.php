@php
    $ar = app()->getLocale() === 'ar';
    $currency = __('EGP');
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('Menu') }} — {{ $shop['name'] }}</title>
    <meta name="description" content="{{ $shop['meta_description'] }}">
    <meta name="theme-color" content="#0a0c11">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ __('Menu') }} — {{ $shop['name'] }}">
    <meta property="og:description" content="{{ $shop['meta_description'] }}">
    <meta property="og:image" content="{{ asset($shop['logo']) }}">
    <meta property="og:url" content="{{ route('menu') }}">
    <link rel="icon" href="{{ asset($shop['mark']) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
</head>
<body>
<header class="hero">
    <a class="lang" href="{{ route('lang', $ar ? 'en' : 'ar') }}">{{ $ar ? 'English' : 'العربية' }}</a>
    <img src="{{ asset($shop['logo']) }}" alt="{{ $shop['name'] }}" width="210" height="210">
    <h1 class="sr">{{ $shop['name'] }}</h1>
    @if($shop['address'])<p>{{ $shop['address'] }}</p>@endif
    @if($shop['phone'])<p><a href="tel:{{ $shop['phone'] }}" dir="ltr">{{ $shop['phone'] }}</a></p>@endif
</header>

<nav class="chips" aria-label="{{ __('Category') }}">
    @foreach($sections as $s)<a href="#section-{{ $s['id'] }}">{{ $ar ? $s['name_ar'] : $s['name_en'] }}</a>@endforeach
</nav>

<main>
    @foreach($sections as $s)
        <section id="section-{{ $s['id'] }}">
            <h2><span>{{ $ar ? $s['name_ar'] : $s['name_en'] }}</span><small>{{ $ar ? $s['name_en'] : $s['name_ar'] }}</small></h2>
            <div class="dishes">
                @foreach($s['dishes'] as $dish)
                    @php($name = $ar ? $dish['name_ar'] : $dish['name_en'])
                    <article class="dish">
                        <img src="{{ $dish['image'] }}" alt="{{ $name }}" loading="lazy" width="104" height="104">
                        <div>
                            <h3>{{ $name }}</h3>
                            <p class="other">{{ $ar ? $dish['name_en'] : $dish['name_ar'] }}</p>
                            @foreach($dish['options'] as $option)
                                @php($size = $option['size'] ? __('size.'.$option['size']) : '')
                                <div class="option">
                                    <span>{{ $size }}</span><i></i><b>{{ App\Support\Money::format($option['price']) }} <small>{{ $currency }}</small></b>
                                    @if($option['available'])
                                        <button type="button" data-add="{{ $option['id'] }}" data-name="{{ trim($name.' '.$size) }}" data-price="{{ $option['price'] }}" aria-label="{{ __('Add') }} {{ $name }} {{ $size }}">+</button>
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
</main>

<footer>
    @if((float) $shop['tax_rate'] > 0)<p>{{ __('Prices do not include tax') }} ({{ (float) $shop['tax_rate'] }}%)</p>@endif
    <p>{{ $shop['footer'] }}</p>
</footer>

<button type="button" class="bar" id="bar" hidden><span>{{ __('My choices') }} (<b id="count">0</b>)</span><b><span id="bar-total">0.00</span> {{ $currency }}</b></button>
<dialog id="sheet">
    <div class="sheet-head"><h2>{{ __('My choices') }}</h2><button type="button" id="close" aria-label="{{ __('Back') }}">✕</button></div>
    <p>{{ __('Show this list to the waiter to order.') }}</p>
    <ul id="picked"></ul>
    <div class="sum"><span>{{ __('Total') }}</span><b><span id="total">0.00</span> {{ $currency }}</b></div>
    <button type="button" class="clear" id="clear">{{ __('Clear') }}</button>
</dialog>
<script src="{{ asset('js/menu.js') }}"></script>
</body>
</html>
