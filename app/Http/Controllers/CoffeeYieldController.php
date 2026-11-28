<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Services\ReportService;
use Illuminate\Http\Request;

/** How many cups every kind of coffee bean makes: single, double and the rest. */
class CoffeeYieldController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        [$from, $to] = ReportController::range($request);

        return view('yield', [
            'from' => $from, 'to' => $to,
            'beans' => Ingredient::where('kind', 'bean')->with('recipeItems.product')->orderBy('id')->get(),
            'used' => $reports->consumption($from, $to),
            'sold' => $reports->soldByProduct($from, $to),
        ]);
    }
}
