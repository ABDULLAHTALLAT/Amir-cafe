@extends('layouts.app')
@section('title', __('Invoices'))
@section('content')
<div class="head"><h1>{{ __('Invoices') }}</h1>
    @if(auth()->user()->isAdmin())<a class="btn" href="{{ route('invoices.export', request()->query()) }}">⬇️ {{ __('Export to Excel (CSV)') }}</a>@endif
</div>
<form class="card row" method="get">
    <input name="q" value="{{ request('q') }}" placeholder="{{ __('Number, name or phone') }}">
    <input type="date" name="from" value="{{ request('from') }}" aria-label="{{ __('From') }}">
    <input type="date" name="to" value="{{ request('to') }}" aria-label="{{ __('To') }}">
    <button class="btn primary">{{ __('Search') }}</button>
</form>
<div class="card">
    <p><b>{{ __('Paid total') }}: <span class="num">{{ App\Support\Money::format($sum) }}</span> {{ __('EGP') }}</b></p>
    <div class="table-wrap"><table>
        <thead><tr><th>{{ __('Invoice') }}</th><th>{{ __('Date') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Cashier') }}</th><th>{{ __('Total') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        <tbody>
        @forelse($invoices as $i)
            <tr>
                <td><a href="{{ route('invoices.show', $i) }}"><b>{{ $i->number }}</b></a></td>
                <td class="num">{{ $i->created_at->format('Y-m-d H:i') }}</td>
                <td>{{ $i->customer_name ?: '—' }}</td><td>{{ $i->user->name }}</td>
                <td class="num">{{ App\Support\Money::format($i->total) }}</td>
                <td><span @class(['badge', 'bad' => $i->isVoid()])>{{ __($i->isVoid() ? 'Cancelled' : 'Paid') }}</span></td>
                <td><a class="btn" target="_blank" href="{{ route('invoices.receipt', $i) }}?print=1" aria-label="{{ __('Print') }}">🖨️</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted center">{{ __('No invoices found') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @include('layouts.pager', ['page' => $invoices])
</div>
@endsection
