@extends('layouts.app')
@section('title', __('Online orders'))
@section('content')
@php($m = fn ($v) => App\Support\Money::format((int) $v))
<div class="head"><h1>🛎️ {{ __('Online orders') }}</h1></div>
<p class="muted">{{ __('Keep this screen open and press "Turn on order alerts" to hear new orders.') }}</p>
<datalist id="drivers">@foreach($drivers as $d)<option value="{{ $d->driver_name }}" data-phone="{{ $d->driver_phone }}"></option>@endforeach</datalist>
<div id="orders-board" data-signature="{{ $signature }}">
<h2>{{ __('New orders') }} ({{ $pending->count() }})</h2>
<div class="grid g2">
    @forelse($pending as $o)
        <article class="card order new">
            @include('online-order-body', ['o' => $o])
            <form class="row" method="post" action="{{ route('online.accept', $o) }}">
                @csrf
                <select name="payment_method" aria-label="{{ __('Payment') }}"><option value="cash">{{ __('Cash') }}</option><option value="card">{{ __('Card') }}</option><option value="wallet">{{ __('Wallet') }}</option></select>
                <label class="inline">⏱️ <input name="prep_minutes" type="number" min="1" max="180" value="{{ $shop['prep_minutes'] }}"> {{ __('minutes to prepare') }}</label>
                <button class="btn primary">✅ {{ __('Accept and prepare') }}</button>
            </form>
            <form class="row" style="margin-top:8px" method="post" action="{{ route('online.reject', $o) }}" onsubmit="return confirm(@js(__('Reject this order?')))">
                @csrf
                <input name="reason" required maxlength="200" placeholder="{{ __('Reason shown to the customer') }}">
                <button class="btn danger">{{ __('Reject') }}</button>
            </form>
        </article>
    @empty
        <p class="muted">{{ __('No new orders') }}</p>
    @endforelse
</div>
<h2 style="margin-top:22px">{{ __('In progress') }} ({{ $working->count() }})</h2>
<div class="grid g2">
    @forelse($working as $o)
        <article class="card order">
            @include('online-order-body', ['o' => $o])
            @if($o->status === 'on_the_way' && $o->driver_token)
                @php($link = $driverBase.route('driver.show', $o->driver_token, false))
                <p>🛵 <b>{{ $o->driver_name }}</b> · <a href="tel:{{ $o->driver_phone }}" dir="ltr">{{ $o->driver_phone }}</a> · {{ $o->driver_seen_at ? __('Sharing location') : __('Has not shared the location yet') }}</p>
                <div class="row">
                    <input readonly dir="ltr" value="{{ $link }}" aria-label="{{ __('Delivery person link') }}">
                    <button type="button" class="btn" data-copy="{{ $link }}">📋 {{ __('Copy link') }}</button>
                    <a class="btn" target="_blank" rel="noopener" href="https://wa.me/{{ App\Support\Phone::whatsapp($o->driver_phone) }}?text={{ urlencode($link) }}">💬 {{ __('Send on WhatsApp') }}</a>
                </div>
            @endif
            <div class="row" style="margin-top:8px">
                <form method="post" class="row" action="{{ route('online.advance', $o) }}">
                    @csrf <input type="hidden" name="from" value="{{ $o->status }}">
                    @if($o->order_type === 'delivery' && $o->nextStatus() === 'on_the_way')
                        <input name="driver_name" required maxlength="100" list="drivers" autocomplete="off" placeholder="{{ __('Delivery person name') }}">
                        <input name="driver_phone" required maxlength="20" type="tel" dir="ltr" placeholder="{{ __('Delivery person phone') }}">
                        <label class="inline">⏱️ <input name="delivery_minutes" type="number" min="1" max="180" value="{{ $o->delivery_minutes }}"> {{ __('minutes to arrive') }}</label>
                    @endif
                    <button class="btn primary">➡️ {{ __('action.'.$o->nextStatus().'.'.$o->order_type) }}</button>
                </form>
                {{-- A cashier can open only the invoices he made --}}
                @if($o->invoice && (auth()->user()->isAdmin() || $o->invoice->user_id === auth()->id()))
                    <a class="btn" target="_blank" href="{{ route('invoices.show', $o->invoice) }}">{{ $o->invoice->number }}</a>
                    <a class="btn" target="_blank" href="{{ route('invoices.receipt', $o->invoice) }}?ticket=1&print=1">🖨️ {{ __('Print') }}</a>
                @endif
            </div>
        </article>
    @empty
        <p class="muted">{{ __('No orders in progress') }}</p>
    @endforelse
</div>
<div class="card" style="margin-top:22px">
    <h2>{{ __('Finished today') }}</h2>
    <div class="table-wrap"><table>
        @forelse($finished as $o)
            <tr><td><b>{{ $o->number() }}</b></td><td>{{ __('order.'.$o->order_type) }} {{ $o->table_number }}</td><td class="num">{{ $m($o->total) }}</td><td><span @class(['badge', 'bad' => $o->status !== 'completed'])>{{ __($o->statusKey($o->status)) }}</span></td><td>{{ $o->reject_reason }}</td></tr>
        @empty
            <tr><td class="muted">—</td></tr>
        @endforelse
    </table></div>
    <p class="muted">{{ __('To cancel an accepted order, the manager cancels its invoice.') }}</p>
</div>
</div>
@endsection
