@extends('layouts.auth')
@section('content')
<form method="post" action="{{ route('login') }}">
    @csrf
    <div class="field"><label for="username">{{ __('Username') }}</label><input id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"></div>
    <div class="field"><label for="password">{{ __('Password') }}</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
    <div class="field check"><input id="remember" type="checkbox" name="remember" value="1"><label for="remember">{{ __('Remember me') }}</label></div>
    <button class="btn primary block">{{ __('Log in') }}</button>
</form>
@endsection
