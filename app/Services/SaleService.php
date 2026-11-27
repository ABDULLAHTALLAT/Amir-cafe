<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(private StockService $stock) {}

    /**
     * Prices and totals are always computed here from the database, never trusted from the browser.
     * $data['token'] makes the request idempotent: a double click cannot create two invoices.
     */
    public function checkout(array $data, User $cashier): Invoice
    {
        if ($existing = Invoice::where('token', $data['token'])->first()) {
            return $existing;
        }

        return DB::transaction(function () use ($data, $cashier) {
            $quantities = [];
            foreach ($data['items'] as $row) {
                $quantities[$row['id']] = ($quantities[$row['id']] ?? 0) + (int) $row['quantity'];
            }

            $products = Product::whereIn('id', array_keys($quantities))->where('is_active', true)->get()->keyBy('id');
            if ($products->count() !== count($quantities)) {
                throw ValidationException::withMessages(['items' => __('Some products are no longer available')]);
            }

            $lines = [];
            $subtotal = 0;
            foreach ($quantities as $id => $qty) {
                $p = $products[$id];
                $total = $p->price * $qty;
                $subtotal += $total;
                $lines[] = [
                    'product_id' => $p->id, 'name_ar' => $p->name_ar, 'name_en' => $p->name_en,
                    'price' => $p->price, 'cost' => $p->cost, 'quantity' => $qty, 'total' => $total,
                    'tracked' => $p->track_stock,
                ];
            }

            $discount = Money::toCents($data['discount'] ?? 0);
            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount' => __('Discount is larger than the total')]);
            }

            $taxRate = (float) Setting::shop()['tax_rate'];
            $tax = (int) round(($subtotal - $discount) * $taxRate / 100);
            $total = $subtotal - $discount + $tax;

            $method = $data['payment_method'];
            $paid = $method === 'cash' && isset($data['paid']) && $data['paid'] !== ''
                ? Money::toCents($data['paid'])
                : $total;
            if ($paid < $total) {
                throw ValidationException::withMessages(['paid' => __('Paid amount is less than the total')]);
            }

            $invoice = Invoice::create([
                'token' => $data['token'],
                'user_id' => $cashier->id,
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'payment_method' => $method,
                'subtotal' => $subtotal, 'discount' => $discount,
                'tax_rate' => $taxRate, 'tax' => $tax, 'total' => $total,
                'paid' => $paid, 'change_due' => $paid - $total,
                'status' => 'paid',
            ]);
            $invoice->update(['number' => 'INV-'.str_pad((string) $invoice->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($lines as $line) {
                $invoice->items()->create($line);
                if ($line['tracked']) {
                    $this->stock->move($products[$line['product_id']], -$line['quantity'], 'sale', $cashier->id, $invoice->number, $invoice->id);
                }
            }

            return $invoice;
        });
    }

    /** Cancel an invoice (kept for audit) and put its items back in stock, exactly once. */
    public function void(Invoice $invoice, User $admin, string $reason): void
    {
        DB::transaction(function () use ($invoice, $admin, $reason) {
            $updated = Invoice::whereKey($invoice->id)->where('status', 'paid')->update([
                'status' => 'void', 'voided_by' => $admin->id, 'voided_at' => now(), 'void_reason' => $reason,
            ]);
            if (! $updated) {
                throw ValidationException::withMessages(['invoice' => __('Invoice is already cancelled')]);
            }

            foreach ($invoice->items()->where('tracked', true)->get() as $item) {
                if ($item->product_id && $product = Product::find($item->product_id)) {
                    $this->stock->move($product, $item->quantity, 'void', $admin->id, $invoice->number, $invoice->id);
                }
            }
        });
    }
}
