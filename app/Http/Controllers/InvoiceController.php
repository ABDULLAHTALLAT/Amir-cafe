<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\SaleService;
use App\Support\Money;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->filtered($request);
        $sum = (clone $query)->where('status', 'paid')->sum('total');

        return view('invoices.index', [
            'invoices' => $query->with('user')->latest('id')->paginate(25)->withQueryString(),
            'sum' => (int) $sum,
        ]);
    }

    public function show(Request $request, Invoice $invoice)
    {
        $this->authorizeInvoice($request, $invoice);

        return view('invoices.show', ['invoice' => $invoice->load('items', 'user')]);
    }

    public function receipt(Request $request, Invoice $invoice)
    {
        $this->authorizeInvoice($request, $invoice);

        return view('invoices.receipt', ['invoice' => $invoice->load('items', 'user')]);
    }

    public function void(Request $request, Invoice $invoice, SaleService $sales)
    {
        $data = $request->validate(['reason' => 'required|string|max:200']);
        $sales->void($invoice, $request->user(), $data['reason']);

        return back()->with('ok', __('Invoice cancelled and stock restored'));
    }

    public function export(Request $request)
    {
        $query = $this->filtered($request)->orderBy('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads Arabic correctly
            fputcsv($out, ['number', 'date', 'customer', 'phone', 'payment', 'discount', 'tax', 'total', 'status']);
            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $i) {
                    fputcsv($out, [
                        $i->number, $i->created_at->format('Y-m-d H:i'), $this->safeCell($i->customer_name),
                        $this->safeCell($i->customer_phone), $i->payment_method, Money::format($i->discount),
                        Money::format($i->tax), Money::format($i->total), $i->status,
                    ]);
                }
            });
            fclose($out);
        }, 'invoices-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Admins see everything; cashiers only see their own invoices. */
    private function filtered(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:100', 'from' => 'nullable|date', 'to' => 'nullable|date']);

        return Invoice::query()
            ->when(! $request->user()->isAdmin(), fn ($q) => $q->where('user_id', $request->user()->id))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('number', 'like', "%{$term}%")
                ->orWhere('customer_name', 'like', "%{$term}%")
                ->orWhere('customer_phone', 'like', "%{$term}%")))
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d));
    }

    private function authorizeInvoice(Request $request, Invoice $invoice): void
    {
        abort_unless($request->user()->isAdmin() || $invoice->user_id === $request->user()->id, 403);
    }

    /** Prevent spreadsheet formula injection in CSV exports. */
    private function safeCell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
