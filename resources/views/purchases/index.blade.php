@extends('layouts.app')
@section('title', __('Purchases'))
@section('content')
<div class="head"><h1>{{ __('Purchases') }}</h1><a class="btn primary" href="{{ route('purchases.create') }}">+ {{ __('New purchase') }}</a></div>
<div class="card"><div class="table-wrap"><table>
    <thead><tr><th>#</th><th>{{ __('Date') }}</th><th>{{ __('Supplier') }}</th><th>{{ __('User') }}</th><th>{{ __('Total') }}</th></tr></thead>
    @forelse($purchases as $p)
        <tr><td><a href="{{ route('purchases.show', $p) }}"><b>PO-{{ str_pad($p->id, 5, '0', STR_PAD_LEFT) }}</b></a></td><td>{{ $p->purchased_at->format('Y-m-d') }}</td><td>{{ $p->supplier?->name ?? '—' }}</td><td>{{ $p->user->name }}</td><td class="num">{{ App\Support\Money::format($p->total) }}</td></tr>
    @empty
        <tr><td colspan="5" class="muted center">{{ __('No purchases yet') }}</td></tr>
    @endforelse
</table></div>@include('layouts.pager', ['page' => $purchases])</div>
@endsection
