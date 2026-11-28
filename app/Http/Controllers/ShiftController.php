<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShiftController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('shifts', [
            'current' => Shift::openFor($user->id),
            'enabled' => Shift::enabled(),
            'shifts' => Shift::with('user')->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))->latest('id')->paginate(20),
        ]);
    }

    public function open(Request $request)
    {
        $data = $request->validate(['opening_cash' => 'required|numeric|min:0|max:1000000']);
        try {
            Shift::create(['user_id' => $request->user()->id, 'open_key' => $request->user()->id, 'opening_cash' => Money::toCents($data['opening_cash'])]);
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['shift' => __('You already have an open shift')]);
        }

        return back()->with('ok', __('Shift opened'));
    }

    public function close(Request $request)
    {
        $data = $request->validate(['counted_cash' => 'required|numeric|min:0|max:10000000', 'note' => 'nullable|string|max:200']);

        DB::transaction(function () use ($request, $data) {
            $shift = Shift::where('open_key', $request->user()->id)->lockForUpdate()->firstOrFail();
            $shift->update([
                // While shifts are switched off nothing is linked to them, so there is no expected amount.
                'expected_cash' => Shift::enabled() ? $shift->expectedNow() : null,
                'counted_cash' => Money::toCents($data['counted_cash']),
                'note' => $data['note'] ?? null,
                'closed_at' => now(),
                'open_key' => null,
            ]);
        });

        return back()->with('ok', __('Shift closed'));
    }
}
