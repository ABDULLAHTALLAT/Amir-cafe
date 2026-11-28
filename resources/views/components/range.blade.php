@props(['from', 'to'])
<form class="card row" method="get">
    <input type="date" name="from" value="{{ $from->toDateString() }}" aria-label="{{ __('From') }}">
    <input type="date" name="to" value="{{ $to->toDateString() }}" aria-label="{{ __('To') }}">
    <button class="btn primary">{{ __('Show') }}</button>
</form>
