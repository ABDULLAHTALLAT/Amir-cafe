@extends('layouts.app')
@section('title', __('Cashier'))
@section('content')
@unless($shift)<div class="alert warn">{{ __('No open shift. Sales will not count in a cash drawer.') }} <a href="{{ route('shifts.index') }}"><u>{{ __('Open shift') }}</u></a></div>@endunless
<div class="alert" id="done" role="status" hidden><span id="done-text"></span> — <a id="done-link" target="_blank" href="#"><u>{{ __('Open receipt') }}</u></a> · <a id="ticket-link" target="_blank" href="#"><u>{{ __('Preparation ticket') }}</u></a></div>
<div class="pos">
    <section>
        <input id="search" type="search" placeholder="{{ __('Search for a product (F2)') }}" aria-label="{{ __('Search') }}">
        <div class="tabs">
            <button type="button" class="btn on" data-category="0">{{ __('All') }}</button>
            @foreach($categories as $c)<button type="button" class="btn" data-category="{{ $c->id }}">{{ $c->name }}</button>@endforeach
        </div>
        <div class="products" id="products"></div>
    </section>
    <aside class="card cart">
        <div class="head" style="margin-bottom:6px"><h2 style="margin:0">{{ __('Current order') }}</h2><button type="button" class="btn" id="clear">{{ __('Clear') }}</button></div>
        <div class="row" id="held"></div>
        <div class="pay">
            <button type="button" class="btn on" data-order="takeaway">{{ __('order.takeaway') }}</button>
            <button type="button" class="btn" data-order="dine_in">{{ __('order.dine_in') }}</button>
            <button type="button" class="btn" data-order="delivery">{{ __('order.delivery') }}</button>
        </div>
        <div class="field" id="table-box" hidden><input id="table_number" maxlength="20" placeholder="{{ __('Table number') }}"></div>
        <div id="lines"></div>
        <div class="field" style="margin-top:10px"><label for="discount">{{ __('Discount (EGP)') }}</label><input id="discount" type="number" min="0" step="0.01" inputmode="decimal"></div>
        <div class="totals num">
            <div><span>{{ __('Subtotal') }}</span><span id="subtotal">0.00</span></div>
            <div><span>{{ __('Tax') }} ({{ (float) $shop['tax_rate'] }}%)</span><span id="tax">0.00</span></div>
            <div class="grand"><span>{{ __('Total') }}</span><span id="total">0.00</span></div>
        </div>
        <div class="pay">
            <button type="button" class="btn on" data-method="cash">{{ __('Cash') }}</button>
            <button type="button" class="btn" data-method="card">{{ __('Card') }}</button>
            <button type="button" class="btn" data-method="wallet">{{ __('Wallet') }}</button>
        </div>
        <div id="cash-box" class="field">
            <label for="paid">{{ __('Amount received (leave empty if exact)') }}</label><input id="paid" type="number" min="0" step="0.01" inputmode="decimal">
            <div class="row" style="justify-content:space-between;margin-top:6px"><b>{{ __('Change') }}</b><b class="num" id="change">0.00</b></div>
        </div>
        <details>
            <summary>{{ __('Customer details (optional)') }}</summary>
            <div class="field"><input id="customer_name" maxlength="100" placeholder="{{ __('Customer name') }}"></div>
            <div class="field"><input id="customer_phone" maxlength="30" inputmode="tel" placeholder="{{ __('Phone number') }}"></div>
        </details>
        <div class="field"><input id="note" maxlength="200" placeholder="{{ __('Order note') }}"></div>
        <div class="field check"><input id="with_ticket" type="checkbox"><label for="with_ticket">{{ __('Print preparation ticket too') }}</label></div>
        <button type="button" class="btn block" id="hold" style="margin-bottom:8px">⏸️ {{ __('Hold order') }}</button>
        <div class="alert bad" id="error" role="alert" hidden></div>
        <button type="button" class="btn primary block" id="submit">🖨️ {{ __('Save and print (F9)') }}</button>
    </aside>
</div>
<script type="application/json" id="pos-data">{!! json_encode([
    'products' => $products,
    'ingredients' => $ingredients,
    'taxRate' => (float) $shop['tax_rate'],
    'checkoutUrl' => route('pos.checkout'),
    'csrf' => csrf_token(),
    'text' => [
        'currency' => __('EGP'), 'available' => __('Available'), 'out' => __('Out of stock'),
        'empty' => __('Tap a product to add it'), 'saved' => __('Invoice saved'), 'change' => __('Change'),
        'failed' => __('Could not save the invoice. Try again.'), 'expired' => __('Session expired. Reload the page.'),
        'confirmClear' => __('Clear the current order?'), 'note' => __('Note (e.g. less sugar)'),
        'resume' => __('Resume order'), 'busyCart' => __('Finish or hold the current order first'),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
@push('scripts')<script src="{{ asset('js/pos.js') }}"></script>@endpush
