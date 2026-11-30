<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Invoice;
use App\Models\OnlineOrder;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(private StockService $stock, private IngredientStockService $ingredients) {}

    /**
     * Prices and totals are always computed here from the database, never trusted from the browser.
     * $data['token'] makes the request idempotent: a double click cannot create two invoices.
     */
    public function checkout(array $data, User $cashier, array $agreedPrices = [], ?float $agreedTaxRate = null): Invoice
    {
        $find = fn () => Invoice::where('token', $data['token'])->where('user_id', $cashier->id)->first();
        if ($existing = $find()) {
            return $existing;
        }

        try {
            // Retried automatically if MySQL reports a deadlock between two cashiers.
            return DB::transaction(fn () => $this->createInvoice($data, $cashier, $agreedPrices, $agreedTaxRate), 3);
        } catch (UniqueConstraintViolationException $e) {
            // Two identical requests arrived together: return the one that was saved.
            return $find() ?? throw $e;
        }
    }

    private function createInvoice(array $data, User $cashier, array $agreedPrices, ?float $agreedTaxRate): Invoice
    {
        $quantities = [];
        $notes = [];
        foreach ($data['items'] as $row) {
            $quantities[$row['id']] = ($quantities[$row['id']] ?? 0) + (int) $row['quantity'];
            $notes[$row['id']] ??= $row['note'] ?? null;
        }

        $products = Product::with('recipe.ingredient')->whereIn('id', array_keys($quantities))->where('is_active', true)->get()->keyBy('id');
        if ($products->count() !== count($quantities)) {
            throw ValidationException::withMessages(['items' => __('Some products are no longer available')]);
        }

        $lines = [];
        $subtotal = 0;
        foreach ($quantities as $id => $qty) {
            $p = $products[$id];
            // Agreed prices come only from a saved online order, never from a request.
            $price = $agreedPrices[$id] ?? $p->price;
            $total = $price * $qty;
            $subtotal += $total;
            $lines[] = [
                'product_id' => $p->id, 'name_ar' => $p->name_ar, 'name_en' => $p->name_en,
                'price' => $price, 'cost' => $p->unitCost(), 'quantity' => $qty, 'total' => $total,
                // A product is stocked either by its recipe or by its own piece count, never both.
                'tracked' => $p->track_stock && $p->recipe->isEmpty(), 'note' => $notes[$id],
            ];
        }

        $discount = Money::toCents($data['discount'] ?? 0);
        if ($discount > $subtotal) {
            throw ValidationException::withMessages(['discount' => __('Discount is larger than the total')]);
        }

        $taxRate = $agreedTaxRate ?? (float) Setting::shop()['tax_rate'];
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
            'shift_id' => Shift::enabled() ? Shift::openFor($cashier->id)?->id : null,
            'order_type' => $data['order_type'] ?? 'takeaway',
            'table_number' => $data['table_number'] ?? null,
            'note' => $data['note'] ?? null,
        ]);
        $invoice->update(['number' => 'INV-'.str_pad((string) $invoice->id, 6, '0', STR_PAD_LEFT)]);

        $needed = [];
        $materials = [];
        foreach ($lines as $line) {
            $item = $invoice->items()->create($line);
            $product = $products[$line['product_id']];
            if ($line['tracked']) {
                $this->stock->move($product, -$line['quantity'], 'sale', $cashier->id, $invoice->number, $invoice->id);
            }
            foreach ($product->recipe as $r) {
                $used = $r->quantity * $line['quantity'];
                $item->ingredients()->create(['ingredient_id' => $r->ingredient_id, 'quantity' => $used]);
                $needed[$r->ingredient_id] = ($needed[$r->ingredient_id] ?? 0) + $used;
                $materials[$r->ingredient_id] = $r->ingredient;
            }
        }
        // Always lock ingredients in the same order to avoid deadlocks.
        ksort($needed);
        foreach ($needed as $id => $quantity) {
            $this->ingredients->move($materials[$id], -$quantity, 'sale', $cashier->id, $invoice->number, $invoice->id);
        }

        return $invoice;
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

            // The customer of a cancelled online order sees that it was cancelled.
            OnlineOrder::where('invoice_id', $invoice->id)->get()
                ->each(fn (OnlineOrder $o) => $o->update([
                    'status' => 'cancelled', 'reject_reason' => $reason, 'driver_lat' => null, 'driver_lng' => null, 'driver_seen_at' => null,
                ]));

            $restore = [];
            foreach ($invoice->items()->with('ingredients')->get() as $item) {
                if ($item->tracked && $item->product_id && $product = Product::find($item->product_id)) {
                    $this->stock->move($product, $item->quantity, 'void', $admin->id, $invoice->number, $invoice->id);
                }
                foreach ($item->ingredients as $used) {
                    if ($used->ingredient_id) {
                        $restore[$used->ingredient_id] = ($restore[$used->ingredient_id] ?? 0) + $used->quantity;
                    }
                }
            }
            ksort($restore);
            foreach ($restore as $id => $quantity) {
                $this->ingredients->move(Ingredient::findOrFail($id), $quantity, 'void', $admin->id, $invoice->number, $invoice->id);
            }
        });
    }
}
