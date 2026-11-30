<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** Customer sign-up, sign-in and order history. */
class CustomerAccountController extends Controller
{
    public function show(Request $request)
    {
        if ($customer = Auth::guard('customer')->user()) {
            return view('account.home', [
                'customer' => $customer,
                'orders' => $customer->orders()->with('items')->latest('id')->limit(20)->get(),
            ]);
        }

        return view('account.auth', ['next' => $request->query('next') === 'cart' ? 'cart' : '']);
    }

    public function register(Request $request)
    {
        $request->merge(['phone' => Phone::normalize($request->input('phone'))]);
        $data = $request->validate([
            'name' => 'required|string|min:2|max:100',
            'phone' => ['required', 'regex:'.Phone::PATTERN, 'unique:customers,phone'],
            'password' => 'required|string|min:6|max:100',
        ], ['phone.unique' => __('This number already has an account. Sign in instead.')]);

        Auth::guard('customer')->login(Customer::create($data), true);

        return $this->signedIn($request);
    }

    public function login(Request $request)
    {
        $request->merge(['phone' => Phone::normalize($request->input('phone'))]);
        $data = $request->validate(['phone' => 'required|string|max:20', 'password' => 'required|string|max:100']);

        if (! Auth::guard('customer')->attempt($data, true)) {
            throw ValidationException::withMessages(['phone' => __('Wrong phone number or password')]);
        }

        return $this->signedIn($request);
    }

    public function logout(Request $request)
    {
        // Only the customer is signed out; a staff session in the same browser stays.
        Auth::guard('customer')->logout();
        $request->session()->regenerate();

        return redirect()->route('menu');
    }

    private function signedIn(Request $request)
    {
        $request->session()->regenerate();

        return $request->input('next') === 'cart'
            ? redirect()->route('menu', ['cart' => 1])
            : redirect()->route('account');
    }
}
