@extends('layouts.app')
@section('title', __('Phone menu & QR'))
@section('content')
<div class="head"><h1>📱 {{ __('Phone menu & QR') }}</h1><a class="btn primary" href="{{ route('menu') }}" target="_blank">{{ __('Open the menu') }}</a></div>
@if($isLocal)<div class="alert bad">{{ __('This address works only on this computer, so phones cannot open it. Run start-network.bat, then write below the computer address on the café Wi-Fi, such as http://192.168.1.10:8000/menu') }}</div>@endif
<form class="card row" method="post" action="{{ route('qr.update') }}">
    @csrf @method('put')
    <input type="url" name="menu_url" dir="ltr" value="{{ old('menu_url', $base) }}" aria-label="{{ __('Menu address') }}">
    <button class="btn primary">{{ __('Save') }}</button>
</form>
<form class="card row" method="get">
    <input name="table" maxlength="10" value="{{ $table }}" placeholder="{{ __('Table number for a table card (optional)') }}">
    <button class="btn">{{ __('Make table card') }}</button>
</form>
<div class="card center">
    @if($table !== null)<p><b>{{ __('Table') }} {{ $table }}</b></p>@endif
    <canvas data-table="{{ $table }}" id="qr" data-url="{{ $url }}" data-logo="{{ asset($shop['mark_dark']) }}" data-name="{{ $shop['name_en'] }}" style="width:100%;max-width:380px;border-radius:18px"></canvas>
    <p class="row" style="justify-content:center;margin-top:12px">
        <button type="button" class="btn primary" id="download">⬇️ {{ __('Download image') }}</button>
        <button type="button" class="btn" id="print">🖨️ {{ __('Print') }}</button>
    </p>
    <p class="muted">{{ __('After printing, scan it with a phone connected to the café Wi-Fi before putting it on the tables.') }}</p>
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/qrcode-generator.js') }}"></script>
<script src="{{ asset('js/menu-qr.js') }}"></script>
@endpush
