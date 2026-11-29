@php
    $ar = app()->getLocale() === 'ar';
    $steps = $order->steps();
    $current = array_search($order->status, $steps, true);
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('Your order') }} {{ $order->number() }} — {{ $shop['name'] }}</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0a0c11">
    <link rel="icon" href="{{ asset($shop['mark']) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/menu.css') }}">
</head>
<body>
<header class="hero">
    <img src="{{ asset($shop['mark']) }}" alt="" width="64" height="64">
    <div><h1>{{ $shop['name'] }}</h1><p>{{ __('Your order') }} {{ $order->number() }}</p></div>
    <a class="lang" href="{{ route('lang', $ar ? 'en' : 'ar') }}">{{ $ar ? 'English' : 'العربية' }}</a>
</header>
<div class="notice" id="notice" role="alert" hidden></div>
<div class="track">
    <div class="panel state" aria-live="polite">
        <span class="big-icon" id="icon"></span>
        <h2 id="label">{{ __($order->statusKey($order->status)) }}</h2>
        <p>{{ __('order.'.$order->order_type) }}@if($order->table_number) · {{ __('Table') }} {{ $order->table_number }}@endif</p>
        <p id="reason" @if(! $order->reject_reason) hidden @endif>{{ $order->reject_reason }}</p>
    </div>
    <div class="panel" id="timeline-box" @if($current === false) hidden @endif>
        <ol class="timeline">
            @foreach($steps as $i => $step)
                <li data-step="{{ $step }}" @class(['done' => $current !== false && $i <= $current, 'now' => $i === $current])>{{ __($order->statusKey($step)) }}</li>
            @endforeach
        </ol>
    </div>
    <div class="panel">
        <button type="button" class="primary" id="enable">🔔 {{ __('Notify me with sound') }}</button>
        <p class="muted">{{ __('Keep this page open to receive updates.') }}</p>
    </div>
    <div class="panel">
        <table>
            @foreach($order->items as $item)
                <tr><td>{{ $item->quantity }} × {{ $item->name }}@if($item->note)<br><small>{{ $item->note }}</small>@endif</td><td>{{ App\Support\Money::format($item->price * $item->quantity) }}</td></tr>
            @endforeach
            @if($order->tax)<tr><td>{{ __('Tax') }}</td><td>{{ App\Support\Money::format($order->tax) }}</td></tr>@endif
            <tr><td><b>{{ __('Total') }}</b></td><td><b>{{ App\Support\Money::format($order->total) }} {{ __('EGP') }}</b></td></tr>
        </table>
    </div>
    <a class="clear" style="display:block;text-align:center" href="{{ route('menu') }}">{{ __('Back to the menu') }}</a>
</div>
<script src="{{ asset('js/track.js') }}" data-status="{{ $order->status }}" data-url="{{ route('order.status', $order->tracking, false) }}" data-type="{{ $order->order_type }}" data-enabled="{{ __('Sound is on') }}"></script>
</body>
</html>
