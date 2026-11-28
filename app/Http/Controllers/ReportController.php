<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        [$from, $to] = self::range($request);

        return view('reports', [
            'from' => $from, 'to' => $to,
            'summary' => $reports->summary($from, $to),
            'products' => $reports->topProducts($from, $to),
            'categories' => $reports->byCategory($from, $to),
            'cashiers' => $reports->byCashier($from, $to),
            'payments' => $reports->groupedBy('payment_method', $from, $to),
            'orderTypes' => $reports->groupedBy('order_type', $from, $to),
            'hours' => $reports->byHour($from, $to),
        ]);
    }

    /** Actual quantities of every ingredient: tea, beans, milk and the rest. */
    public function ingredients(Request $request, ReportService $reports)
    {
        [$from, $to] = self::range($request);

        return view('ledger', ['from' => $from, 'to' => $to, 'ledger' => $reports->ingredientLedger($from, $to)]);
    }

    /** Date range from the request, defaulting to the current month. */
    public static function range(Request $request): array
    {
        $data = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        $from = Carbon::parse($data['from'] ?? today()->startOfMonth());
        $to = Carbon::parse($data['to'] ?? today());

        return $from->gt($to) ? [$to, $from] : [$from, $to];
    }
}
