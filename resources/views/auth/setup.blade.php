@extends('layouts.auth')
@section('content')
<p class="center muted">{{ __('Create the owner account') }}</p>
<form method="post" action="{{ route('setup') }}">
    @csrf
    <div class="field"><label for="name">{{ __('Name') }}</label><input id="name" name="name" value="{{ old('name') }}" required></div>
    <div class="field"><label for="username">{{ __('Username') }}</label><input id="username" name="username" value="{{ old('username') }}" required dir="ltr"></div>
    <div class="field"><label for="password">{{ __('Password (8 characters or more)') }}</label><input id="password" type="password" name="password" required minlength="8"></div>
    <div class="field"><label for="password_confirmation">{{ __('Confirm password') }}</label><input id="password_confirmation" type="password" name="password_confirmation" required></div>
    <button class="btn primary block">{{ __('Start') }}</button>
</form>
@endsection
