<div class="head" style="margin-bottom:8px">
    <h2 style="margin:0">{{ $o->number() }} · {{ __('order.'.$o->order_type) }}@if($o->table_number) · {{ __('Table') }} {{ $o->table_number }}@endif</h2>
    <span class="badge">{{ __($o->statusKey($o->status)) }}</span>
</div>
<p class="muted">{{ $o->created_at->format('h:i A') }}@if($o->prep_minutes && $o->status === 'preparing') · ⏱️ {{ $o->accepted_at->copy()->addMinutes($o->prep_minutes)->format('h:i A') }}@endif</p>
@if($o->customer_name)<p>👤 <b>{{ $o->customer_name }}</b>@if($o->customer_phone) · <a href="tel:{{ $o->customer_phone }}" dir="ltr">📞 {{ $o->customer_phone }}</a> · <a target="_blank" rel="noopener" href="https://wa.me/{{ App\Support\Phone::whatsapp($o->customer_phone) }}">💬 {{ __('WhatsApp') }}</a>@endif</p>@endif
@if($o->address)<p>📍 {{ $o->address }}</p>@endif
@if($o->lat !== null)<p><a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ $o->lat }},{{ $o->lng }}">🗺️ {{ __('Customer location on the map') }}</a></p>@endif
<table>
    @foreach($o->items as $item)
        <tr><td><b>{{ $item->quantity }} ×</b> {{ $item->name }}@if($item->note)<div class="muted">↳ {{ $item->note }}</div>@endif</td><td class="num">{{ App\Support\Money::format($item->price * $item->quantity) }}</td></tr>
    @endforeach
</table>
@if($o->note)<p>📝 {{ $o->note }}</p>@endif
<p><b>{{ __('Total') }}: {{ App\Support\Money::format($o->total) }} {{ __('EGP') }}</b></p>
