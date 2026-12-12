@extends('layouts.app')
@section('title', __('Online orders'))
@section('content')
@php
    $m = fn ($v) => App\Support\Money::format((int) $v);
    $counts = $orders->countBy('order_type');
    $chip = fn ($status) => match ($status) { 'pending' => 'warn', 'preparing' => 'busy', 'ready' => 'go', 'on_the_way' => 'go', default => '' };
@endphp
<div class="head"><h1>🛎️ {{ __('Online orders') }}</h1></div>
<p class="muted">{{ __('Keep this screen open and press "Turn on order alerts" to hear new orders.') }}</p>
<datalist id="drivers">@foreach($drivers as $d)<option value="{{ $d->driver_name }}" data-phone="{{ $d->driver_phone }}"></option>@endforeach</datalist>

<div id="orders-board" class="resto" data-signature="{{ $signature }}">
    {{-- Left: the line of orders and the items of the chosen one. Right: its details and actions. --}}
    <div class="resto-main">
        <section class="resto-card queue">
            <header>
                <h2>{{ __('Order line') }}</h2>
                <div class="seg" role="tablist">
                    <button type="button" class="on" data-filter="all">{{ __('All') }} <b>{{ $orders->count() }}</b></button>
                    @foreach(['dine_in', 'takeaway', 'delivery'] as $type)
                        <button type="button" data-filter="{{ $type }}">{{ __('order.'.$type) }} <b>{{ $counts[$type] ?? 0 }}</b></button>
                    @endforeach
                </div>
            </header>
            <div class="line-grid">
                @forelse($orders as $o)
                    <button type="button" class="mini" data-order="{{ $o->id }}" data-type="{{ $o->order_type }}">
                        <span class="who">{{ $o->customer_name ?: __('Customer') }}<small>{{ $o->number() }}</small></span>
                        <span class="meta">{{ trans_choice(':count item|:count items', $o->items->sum('quantity'), ['count' => $o->items->sum('quantity')]) }} <time>{{ $o->created_at->diffForHumans(short: true) }}</time></span>
                        <span class="chips-row">
                            <i class="chip type">{{ $o->order_type === 'dine_in' ? __('Table').' '.$o->table_number : __('order.'.$o->order_type) }}</i>
                            <i class="chip {{ $chip($o->status) }}">{{ __('state.'.$o->status) }}</i>
                        </span>
                    </button>
                @empty
                    <p class="muted">{{ __('No new orders') }}</p>
                @endforelse
            </div>
        </section>

        <section class="resto-card explore">
            <header><h2>{{ __('Order items') }}</h2></header>
            @foreach($orders as $o)
                <div class="items-grid" data-items="{{ $o->id }}" hidden>
                    @foreach($o->items as $item)
                        <article class="piece">
                            <img src="{{ $item->product ? $item->product->imageUrl() : asset('img/products/placeholder.webp') }}" alt="" loading="lazy">
                            <div>
                                <small>{{ $item->product?->category?->name }}</small>
                                <b>{{ $item->name }}</b>
                                @if($item->note)<em>↳ {{ $item->note }}</em>@endif
                                <span class="qty"><i>{{ $item->quantity }}</i> × {{ $m($item->price) }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endforeach
            <p class="muted empty-pick" @if($orders->isNotEmpty()) hidden @endif>{{ __('No orders in progress') }}</p>
        </section>

        <section class="resto-card done">
            <header><h2>{{ __('Finished today') }}</h2></header>
            <div class="table-wrap"><table>
                @forelse($finished as $o)
                    <tr><td><b>{{ $o->number() }}</b></td><td>{{ __('order.'.$o->order_type) }} {{ $o->table_number }}</td><td class="num">{{ $m($o->total) }}</td><td><span @class(['badge', 'bad' => $o->status !== 'completed'])>{{ __($o->statusKey($o->status)) }}</span></td><td>{{ $o->reject_reason }}</td></tr>
                @empty
                    <tr><td class="muted">—</td></tr>
                @endforelse
            </table></div>
            <p class="muted">{{ __('To cancel an accepted order, the manager cancels its invoice.') }}</p>
        </section>
    </div>

    <aside class="resto-side">
        @foreach($orders as $o)
            <div class="detail" data-detail="{{ $o->id }}" hidden>
                <header>
                    <h2>{{ __('Order details') }}</h2>
                    <span class="chip {{ $chip($o->status) }}">{{ __($o->statusKey($o->status)) }}</span>
                </header>
                <div class="types-row">
                    @foreach(['dine_in', 'takeaway', 'delivery'] as $type)<span @class(['on' => $o->order_type === $type])>{{ __('order.'.$type) }}</span>@endforeach
                </div>
                <div class="field-box">
                    <b>{{ $o->customer_name ?: __('Customer') }}</b>
                    @if($o->customer_phone)<span><a href="tel:{{ $o->customer_phone }}" dir="ltr">📞 {{ $o->customer_phone }}</a> · <a target="_blank" rel="noopener" href="https://wa.me/{{ App\Support\Phone::whatsapp($o->customer_phone) }}">💬 {{ __('WhatsApp') }}</a></span>@endif
                    @if($o->order_type === 'dine_in')<span>🍽️ {{ __('Table') }} <b>{{ $o->table_number }}</b></span>@endif
                    @if($o->address)<span>📍 {{ $o->address }}</span>@endif
                    @if($o->lat !== null)<a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ $o->lat }},{{ $o->lng }}">🗺️ {{ __('Customer location on the map') }}</a>@endif
                </div>
                <p class="order-no">{{ __('Order') }} {{ $o->number() }}<span>{{ $o->created_at->format('h:i A') }}@if($o->prep_minutes && $o->status === 'preparing') · ⏱️ {{ $o->accepted_at->copy()->addMinutes($o->prep_minutes)->format('h:i A') }}@endif</span></p>
                <div class="lines">
                    @foreach($o->items as $item)
                        <div class="line-row"><span><b>{{ $item->name }}</b>@if($item->note)<small>↳ {{ $item->note }}</small>@endif</span><i>{{ $item->quantity }} ×</i><em>{{ $m($item->price * $item->quantity) }}</em></div>
                    @endforeach
                </div>
                @if($o->note)<p class="note-box">📝 {{ $o->note }}</p>@endif
                <div class="total"><span>{{ __('Total') }}</span><b>{{ $m($o->total) }} {{ __('EGP') }}</b></div>

                @if($o->status === 'pending')
                    <form class="act" method="post" action="{{ route('online.accept', $o) }}">
                        @csrf
                        <div class="row">
                            <select name="payment_method" aria-label="{{ __('Payment') }}"><option value="cash">{{ __('Cash') }}</option><option value="card">{{ __('Card') }}</option><option value="wallet">{{ __('Wallet') }}</option></select>
                            <label class="inline">⏱️ <input name="prep_minutes" type="number" min="1" max="180" value="{{ $shop['prep_minutes'] }}"> {{ __('minutes to prepare') }}</label>
                        </div>
                        <button class="place">✅ {{ __('Accept and prepare') }}</button>
                    </form>
                    <form class="act" method="post" action="{{ route('online.reject', $o) }}" onsubmit="return confirm(@js(__('Reject this order?')))">
                        @csrf
                        <input name="reason" required maxlength="200" placeholder="{{ __('Reason shown to the customer') }}">
                        <button class="ghost">{{ __('Reject') }}</button>
                    </form>
                @else
                    @if($o->status === 'on_the_way' && $o->driver_token)
                        @php($link = $driverBase.route('driver.show', $o->driver_token, false))
                        <p>🛵 <b>{{ $o->driver_name }}</b> · <a href="tel:{{ $o->driver_phone }}" dir="ltr">{{ $o->driver_phone }}</a> · {{ $o->driver_seen_at ? __('Sharing location') : __('Has not shared the location yet') }}</p>
                        <div class="row">
                            <input readonly dir="ltr" value="{{ $link }}" aria-label="{{ __('Delivery person link') }}">
                            <button type="button" class="ghost" data-copy="{{ $link }}">📋 {{ __('Copy link') }}</button>
                            <a class="ghost" target="_blank" rel="noopener" href="https://wa.me/{{ App\Support\Phone::whatsapp($o->driver_phone) }}?text={{ urlencode($link) }}">💬 {{ __('Send on WhatsApp') }}</a>
                        </div>
                    @endif
                    <form class="act" method="post" action="{{ route('online.advance', $o) }}">
                        @csrf <input type="hidden" name="from" value="{{ $o->status }}">
                        @if($o->order_type === 'delivery' && $o->nextStatus() === 'on_the_way')
                            <input name="driver_name" required maxlength="100" list="drivers" autocomplete="off" placeholder="{{ __('Delivery person name') }}">
                            <input name="driver_phone" required maxlength="20" type="tel" dir="ltr" placeholder="{{ __('Delivery person phone') }}">
                            <label class="inline">⏱️ <input name="delivery_minutes" type="number" min="1" max="180" value="{{ $o->delivery_minutes }}"> {{ __('minutes to arrive') }}</label>
                        @endif
                        <button class="place">➡️ {{ __('action.'.$o->nextStatus().'.'.$o->order_type) }}</button>
                    </form>
                @endif
                {{-- A cashier can open only the invoices he made --}}
                @if($o->invoice && (auth()->user()->isAdmin() || $o->invoice->user_id === auth()->id()))
                    <div class="row">
                        <a class="ghost" target="_blank" href="{{ route('invoices.show', $o->invoice) }}">{{ $o->invoice->number }}</a>
                        <a class="ghost" target="_blank" href="{{ route('invoices.receipt', $o->invoice) }}?ticket=1&print=1">🖨️ {{ __('Print') }}</a>
                    </div>
                @endif
            </div>
        @endforeach
        <p class="muted empty-pick" @if($orders->isNotEmpty()) hidden @endif>{{ __('No new orders') }}</p>
    </aside>
</div>
@push('scripts')<script src="{{ asset('js/orders-board.js') }}"></script>@endpush
@endsection
