@extends('layouts.app')
@section('title', __('Users'))
@section('content')
<div class="head"><h1>{{ __('Users') }}</h1></div>
<div class="card"><div class="table-wrap"><table>
    @foreach($users as $u)
        <tr>
            <td><b>{{ $u->name }}</b><div class="muted">{{ $u->username }} — {{ __($u->isAdmin() ? 'Manager' : 'Cashier') }}</div></td>
            <td><form class="row" method="post" action="{{ route('users.update', $u) }}">
                @csrf @method('put')
                <input type="password" name="password" minlength="8" placeholder="{{ __('New password (optional)') }}" autocomplete="new-password">
                <select name="is_active" aria-label="{{ __('Status') }}"><option value="1" @selected($u->is_active)>{{ __('Active') }}</option><option value="0" @selected(! $u->is_active)>{{ __('Disabled') }}</option></select>
                <button class="btn">{{ __('Save') }}</button>
            </form></td>
        </tr>
    @endforeach
</table></div></div>
<form class="card" method="post" action="{{ route('users.store') }}">
    @csrf
    <h2>{{ __('Add user') }}</h2>
    <div class="row">
        <input name="name" required placeholder="{{ __('Name') }}">
        <input name="username" required placeholder="{{ __('Username') }}">
        <input type="password" name="password" required minlength="8" placeholder="{{ __('Password') }}" autocomplete="new-password">
        <select name="role"><option value="cashier">{{ __('Cashier') }}</option><option value="admin">{{ __('Manager') }}</option></select>
        <button class="btn primary">{{ __('Add') }}</button>
    </div>
</form>
@endsection
