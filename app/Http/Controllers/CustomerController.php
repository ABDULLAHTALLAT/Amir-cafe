<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

/** The owner's view of the customers who have accounts. */
class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? null;

        $customers = Customer::query()
            ->when($q, fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")))
            ->withCount('orders')
            ->withSum(['orders as spent' => fn ($o) => $o->where('status', 'completed')], 'total')
            ->withMax('orders', 'created_at')
            ->latest('id')->paginate(30)->withQueryString();

        return view('customers', ['customers' => $customers, 'q' => $q]);
    }

    /** No SMS service is connected, so the owner sets a new password when a customer forgets it. */
    public function password(Request $request, Customer $customer)
    {
        $data = $request->validate(['password' => 'required|string|min:6|max:100']);
        // Clearing the token ends the "stay signed in" cookie on phones that used the old password.
        $customer->forceFill(['password' => $data['password'], 'remember_token' => null])->save();

        return back()->with('ok', __('Saved successfully'));
    }
}
