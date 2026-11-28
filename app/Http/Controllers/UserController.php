<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', ['users' => User::orderBy('id')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'required|alpha_dash|max:50|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,cashier',
        ]);
        User::create($data + ['is_active' => true]);

        return back()->with('ok', __('Saved successfully'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate(['password' => 'nullable|string|min:8', 'is_active' => 'required|boolean']);
        // An admin cannot lock themselves out.
        if ($user->is($request->user())) {
            $data['is_active'] = true;
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        return back()->with('ok', __('Saved successfully'));
    }
}
