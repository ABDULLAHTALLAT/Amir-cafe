<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Invoice::where('status', 'paid')->whereDate('created_at', today());
        $sales = (int) (clone $today)->sum('total');
        $count = (clone $today)->count();
        $tax = (int) (clone $today)->sum('tax');
        $cost = (int) InvoiceItem::whereIn('invoice_id', (clone $today)->select('id'))->sum(DB::raw('cost * quantity'));

        $since = today()->subDays(6);
        $byDay = Invoice::where('status', 'paid')->where('created_at', '>=', $since)
            ->selectRaw('date(created_at) as day, sum(total) as total')->groupBy('day')->pluck('total', 'day');
        $week = collect(range(0, 6))->map(function ($i) use ($since, $byDay) {
            $date = $since->copy()->addDays($i);

            return ['label' => $date->translatedFormat('D'), 'total' => (int) ($byDay[$date->toDateString()] ?? 0)];
        });

        $top = InvoiceItem::join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->where('invoices.status', 'paid')->where('invoices.created_at', '>=', $since)
            ->selectRaw('name_ar, name_en, sum(quantity) as qty, sum(invoice_items.total) as amount')
            ->groupBy('name_ar', 'name_en')->orderByDesc('qty')->limit(5)->get();

        return view('dashboard', [
            'sales' => $sales,
            'count' => $count,
            'average' => $count ? intdiv($sales, $count) : 0,
            'profit' => $sales - $tax - $cost,
            'week' => $week,
            'top' => $top,
            'payments' => (clone $today)->selectRaw('payment_method, sum(total) as total')->groupBy('payment_method')->pluck('total', 'payment_method'),
            'low' => Product::lowStock()->orderBy('stock')->limit(10)->get(),
            'recent' => Invoice::latest('id')->limit(6)->get(),
        ]);
    }
}
