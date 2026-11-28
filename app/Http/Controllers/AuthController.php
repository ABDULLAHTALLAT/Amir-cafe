<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return User::exists() ? view('auth.login') : redirect()->route('setup');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['username' => 'required|string', 'password' => 'required|string']);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['username' => __('Wrong username or password')])->onlyInput('username');
        }
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    /** First run only: the owner creates the admin account, so there is no default password. */
    public function showSetup()
    {
        return User::exists() ? redirect()->route('login') : view('auth.setup');
    }

    public function setup(Request $request)
    {
        abort_if(User::exists(), 403);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'required|alpha_dash|max:50',
            'password' => 'required|string|min:8|confirmed',
        ]);
        Auth::login(User::create($data + ['role' => 'admin', 'is_active' => true]));
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
