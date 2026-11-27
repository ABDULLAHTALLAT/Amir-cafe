<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        return view('suppliers', ['suppliers' => Supplier::withCount('purchases')->withSum('purchases', 'total')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        Supplier::create($this->validated($request));

        return back()->with('ok', __('Saved successfully'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($this->validated($request));

        return back()->with('ok', __('Saved successfully'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:200',
        ]);
    }
}
