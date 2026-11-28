@extends('layouts.app')
@section('title', __('Suppliers'))
@section('content')
<div class="head"><h1>{{ __('Suppliers') }}</h1></div>
<form class="card row" method="post" action="{{ route('suppliers.store') }}">
    @csrf
    <input name="name" required placeholder="{{ __('Name') }}"><input name="phone" placeholder="{{ __('Phone number') }}"><input name="address" placeholder="{{ __('Address') }}">
    <button class="btn primary">{{ __('Add') }}</button>
</form>
<div class="card">
    @forelse($suppliers as $s)
        <form class="row entry-row" method="post" action="{{ route('suppliers.update', $s) }}">
            @csrf @method('put')
            <input name="name" required value="{{ $s->name }}" aria-label="{{ __('Name') }}"><input name="phone" value="{{ $s->phone }}" aria-label="{{ __('Phone number') }}"><input name="address" value="{{ $s->address }}" aria-label="{{ __('Address') }}">
            <span class="num muted">{{ $s->purchases_count }} {{ __('Purchases') }} · {{ App\Support\Money::format((int) $s->purchases_sum_total) }}</span>
            <button class="btn">{{ __('Save') }}</button>
        </form>
    @empty
        <p class="muted">{{ __('No suppliers yet') }}</p>
    @endforelse
</div>
@endsection
