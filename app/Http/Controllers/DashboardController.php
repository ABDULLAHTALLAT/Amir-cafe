<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Shift;
use App\Services\ReportService;

class DashboardController extends Controller
{
    public function index(ReportService $reports)
    {
        $today = today();
        $since = today()->subDays(13);

        $byDay = Invoice::where('status', 'paid')->where('created_at', '>=', $since)
            ->selectRaw('date(created_at) as day, sum(total) as total')->groupBy('day')->pluck('total', 'day');
        $days = collect(range(0, 13))->map(function ($i) use ($since, $byDay) {
            $date = $since->copy()->addDays($i);

            return ['label' => $date->format('d/m'), 'total' => (int) ($byDay[$date->toDateString()] ?? 0)];
        });

        return view('dashboard', [
            'today' => $reports->summary($today, $today),
            'yesterday' => $reports->summary(today()->subDay(), today()->subDay()),
            'month' => $reports->summary(today()->startOfMonth(), $today),
            'days' => $days,
            'hours' => $reports->byHour($today, $today),
            'top' => $reports->topProducts($since, $today, 7),
            'categories' => $reports->byCategory($since, $today),
            'payments' => $reports->groupedBy('payment_method', $today, $today),
            'beans' => Ingredient::where('kind', 'bean')->orderBy('id')->get(),
            'lowIngredients' => Ingredient::lowStock()->orderBy('stock')->limit(10)->get(),
            'low' => Product::lowStock()->orderBy('stock')->limit(10)->get(),
            'recent' => Invoice::latest('id')->limit(8)->get(),
            'openShifts' => Shift::enabled() ? Shift::with('user')->whereNotNull('open_key')->get() : null,
        ]);
    }
}
