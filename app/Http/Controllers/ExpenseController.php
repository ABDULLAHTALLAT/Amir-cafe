<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Shift;
use App\Support\Money;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = ReportController::range($request);
        $query = Expense::whereDate('spent_at', '>=', $from)->whereDate('spent_at', '<=', $to);

        return view('expenses', [
            'from' => $from, 'to' => $to,
            'shiftsEnabled' => Shift::enabled(),
            'sum' => (int) (clone $query)->sum('amount'),
            'expenses' => $query->with('user')->orderByDesc('spent_at')->orderByDesc('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|in:'.implode(',', Expense::CATEGORIES),
            'amount' => 'required|numeric|gt:0|max:10000000',
            'spent_at' => 'required|date|before_or_equal:today',
            'note' => 'nullable|string|max:200',
        ]);
        $fromDrawer = Shift::enabled() && $request->boolean('from_drawer');
        $shift = $fromDrawer ? Shift::openFor($request->user()->id) : null;
        if ($fromDrawer && ! $shift) {
            return back()->withErrors(['from_drawer' => __('Open a shift first to pay from the drawer')])->withInput();
        }
        Expense::create(array_merge($data, [
            'amount' => Money::toCents($data['amount']), 'user_id' => $request->user()->id, 'shift_id' => $shift?->id,
        ]));

        return back()->with('ok', __('Saved successfully'));
    }

    /** Expenses that belong to a closed shift are locked, so its cash count stays true. */
    public function destroy(Expense $expense)
    {
        if ($expense->shift_id && Shift::whereKey($expense->shift_id)->whereNotNull('closed_at')->exists()) {
            return back()->withErrors(['expense' => __('This expense belongs to a closed shift')]);
        }
        $expense->delete();

        return back()->with('ok', __('Deleted'));
    }
}
