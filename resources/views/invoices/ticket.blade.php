{{-- Preparation order for the barista: items and notes, no prices. --}}
<div class="paper ticket">
    <div class="c"><h1>{{ __('Preparation ticket') }}</h1><div dir="ltr">{{ $invoice->number }} · {{ $invoice->created_at->format('h:i A') }}</div></div>
    <div class="c"><b>{{ __('order.'.$invoice->order_type) }}@if($invoice->table_number) — {{ __('Table') }} {{ $invoice->table_number }}@endif</b></div>
    <hr>
    <table>
        @foreach($invoice->items as $item)
            <tr><td>{{ $item->quantity }} ×</td><td>{{ $item->name }}@if($item->note)<div>↳ {{ $item->note }}</div>@endif</td></tr>
        @endforeach
    </table>
    @if($invoice->note)<hr><div>{{ $invoice->note }}</div>@endif
</div>
