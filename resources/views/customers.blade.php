@extends('layouts.app')
@section('title', __('Customers'))
@section('content')
<div class="head"><h1>🧑‍🤝‍🧑 {{ __('Customers') }} ({{ $customers->total() }})</h1></div>
<form class="row card" method="get"><input name="q" value="{{ $q }}" placeholder="{{ __('Search by name or phone') }}"><button class="btn primary">{{ __('Search') }}</button></form>
<div class="card"><div class="table-wrap"><table>
    <tr><th>{{ __('Name') }}</th><th>{{ __('Phone number') }}</th><th>{{ __('Address') }}</th><th>{{ __('Orders') }}</th><th>{{ __('Completed orders total') }}</th><th>{{ __('Last order') }}</th><th>{{ __('New password') }}</th></tr>
    @forelse($customers as $c)
        <tr>
            <td><b>{{ $c->name }}</b></td>
            <td class="num"><a href="tel:{{ $c->phone }}" dir="ltr">{{ $c->phone }}</a> <a target="_blank" rel="noopener" href="https://wa.me/{{ App\Support\Phone::whatsapp($c->phone) }}" aria-label="{{ __('WhatsApp') }}">💬</a></td>
            <td>{{ $c->address }}</td>
            <td class="num">{{ $c->orders_count }}</td>
            <td class="num">{{ App\Support\Money::format((int) $c->spent) }}</td>
            <td class="num">{{ $c->orders_max_created_at ? \Illuminate\Support\Carbon::parse($c->orders_max_created_at)->format('Y-m-d h:i A') : '—' }}</td>
            <td><form class="row" method="post" action="{{ route('customers.password', $c) }}">@csrf @method('put')<input name="password" required minlength="6" maxlength="100" autocomplete="off"><button class="btn">{{ __('Save') }}</button></form></td>
        </tr>
    @empty
        <tr><td colspan="7" class="muted">{{ __('No customers yet') }}</td></tr>
    @endforelse
</table></div></div>
@include('layouts.pager', ['page' => $customers])
@endsection
