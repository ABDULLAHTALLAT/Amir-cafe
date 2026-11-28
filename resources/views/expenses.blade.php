@extends('layouts.app')
@section('title', __('Expenses'))
@section('content')
<div class="head"><h1>{{ __('Expenses') }}</h1><b>{{ __('Total') }}: {{ App\Support\Money::format($sum) }} {{ __('EGP') }}</b></div>
<form class="card row" method="post" action="{{ route('expenses.store') }}">
    @csrf
    <select name="category" aria-label="{{ __('Category') }}">@foreach(App\Models\Expense::CATEGORIES as $c)<option value="{{ $c }}" @selected(old('category') === $c)>{{ __('expense.'.$c) }}</option>@endforeach</select>
    <input type="number" name="amount" min="0.01" step="0.01" required placeholder="{{ __('Amount') }}" value="{{ old('amount') }}">
    <input type="date" name="spent_at" required value="{{ old('spent_at', today()->toDateString()) }}" aria-label="{{ __('Date') }}">
    <input name="note" maxlength="200" placeholder="{{ __('Note') }}" value="{{ old('note') }}">
    @if($shiftsEnabled)<span class="check"><input id="from_drawer" type="checkbox" name="from_drawer" value="1"><label for="from_drawer">{{ __('Paid from the cash drawer') }}</label></span>@endif
    <button class="btn primary">{{ __('Add') }}</button>
</form>
<x-range :from="$from" :to="$to" />
<div class="card"><div class="table-wrap"><table>
    @forelse($expenses as $e)
        <tr><td>{{ $e->spent_at->format('Y-m-d') }}</td><td>{{ __('expense.'.$e->category) }}</td><td class="num">{{ App\Support\Money::format($e->amount) }}</td><td>{{ $e->note }}</td><td>{{ $e->user->name }}</td>
            <td><form method="post" action="{{ route('expenses.destroy', $e) }}" onsubmit="return confirm(@js(__('Delete this expense?')))">@csrf @method('delete')<button class="btn">{{ __('Delete') }}</button></form></td></tr>
    @empty
        <tr><td class="muted center">{{ __('No expenses in this period') }}</td></tr>
    @endforelse
</table></div>@include('layouts.pager', ['page' => $expenses])</div>
@endsection
