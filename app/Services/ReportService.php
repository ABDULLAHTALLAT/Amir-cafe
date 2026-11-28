<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\IngredientMovement;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceItemIngredient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    private function invoices(Carbon $from, Carbon $to)
    {
        return Invoice::where('status', 'paid')->whereBetween('invoices.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
    }

    /** Profit and loss in piasters. Purchases are stock, so they only become cost when used. */
    public function summary(Carbon $from, Carbon $to): array
    {
        $sales = $this->invoices($from, $to);
        $total = (int) (clone $sales)->sum('total');
        $tax = (int) (clone $sales)->sum('tax');
        $count = (clone $sales)->count();
        $cost = (int) InvoiceItem::whereIn('invoice_id', (clone $sales)->select('id'))->sum(DB::raw('cost * quantity'));
        $waste = -(int) IngredientMovement::where('type', 'waste')
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->sum('value');
        $expenses = (int) Expense::whereDate('spent_at', '>=', $from)->whereDate('spent_at', '<=', $to)->sum('amount');

        return [
            'sales' => $total,
            'count' => $count,
            'average' => $count ? intdiv($total, $count) : 0,
            'discount' => (int) (clone $sales)->sum('discount'),
            'tax' => $tax,
            'cost' => $cost,
            'gross' => $total - $tax - $cost,
            'waste' => $waste,
            'expenses' => $expenses,
            'net' => $total - $tax - $cost - $waste - $expenses,
        ];
    }

    public function topProducts(Carbon $from, Carbon $to, int $limit = 20)
    {
        return InvoiceItem::join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->whereIn('invoices.id', $this->invoices($from, $to)->select('id'))
            ->selectRaw('name_ar, name_en, sum(quantity) as qty, sum(invoice_items.total) as amount, sum(invoice_items.cost * quantity) as cost')
            ->groupBy('name_ar', 'name_en')->orderByDesc('qty')->limit($limit)->get();
    }

    public function byCategory(Carbon $from, Carbon $to)
    {
        return InvoiceItem::leftJoin('products', 'products.id', '=', 'invoice_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('invoice_id', $this->invoices($from, $to)->select('id'))
            ->selectRaw('categories.name_ar, categories.name_en, sum(invoice_items.total) as amount')
            ->groupBy('categories.name_ar', 'categories.name_en')->orderByDesc('amount')->get();
    }

    public function byCashier(Carbon $from, Carbon $to)
    {
        return $this->invoices($from, $to)->join('users', 'users.id', '=', 'invoices.user_id')
            ->selectRaw('users.name, count(*) as orders, sum(invoices.total) as amount')
            ->groupBy('users.id', 'users.name')->orderByDesc('amount')->get();
    }

    public function groupedBy(string $column, Carbon $from, Carbon $to)
    {
        abort_unless(in_array($column, ['payment_method', 'order_type'], true), 500);

        return $this->invoices($from, $to)->selectRaw("$column, sum(total) as amount")->groupBy($column)->pluck('amount', $column);
    }

    /** Sales per hour of the day, to see the busy times. */
    public function byHour(Carbon $from, Carbon $to): array
    {
        $hours = array_fill(0, 24, 0);
        foreach ($this->invoices($from, $to)->select('id', 'total', 'created_at')->lazy() as $invoice) {
            $hours[$invoice->created_at->hour] += $invoice->total;
        }

        return $hours;
    }

    /** Grams, millilitres or pieces consumed by sales, keyed by ingredient id. */
    public function consumption(Carbon $from, Carbon $to)
    {
        return InvoiceItemIngredient::join('invoice_items', 'invoice_items.id', '=', 'invoice_item_ingredients.invoice_item_id')
            ->whereIn('invoice_items.invoice_id', $this->invoices($from, $to)->select('id'))
            ->selectRaw('ingredient_id, sum(invoice_item_ingredients.quantity) as used')
            ->groupBy('ingredient_id')->pluck('used', 'ingredient_id');
    }

    /** Cups sold per product id. */
    public function soldByProduct(Carbon $from, Carbon $to)
    {
        return InvoiceItem::whereIn('invoice_id', $this->invoices($from, $to)->select('id'))
            ->selectRaw('product_id, sum(quantity) as qty')->groupBy('product_id')->pluck('qty', 'product_id');
    }
}
