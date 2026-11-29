<?php

namespace App\Services;

use App\Models\OnlineOrder;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OnlineOrderService
{
    /** Protects the staff screen from being flooded. */
    public const MAX_PENDING = 40;

    public function __construct(private SaleService $sales) {}

    /** Saves a customer order. Prices come from the database. No stock or sales change yet. */
    public function place(array $data): OnlineOrder
    {
        $find = fn () => OnlineOrder::where('token', $data['token'])->first();
        if ($existing = $find()) {
            return $existing;
        }
        if (OnlineOrder::where('status', 'pending')->count() >= self::MAX_PENDING) {
            throw ValidationException::withMessages(['items' => __('We are very busy now. Please order from the staff.')]);
        }

        try {
            return DB::transaction(function () use ($data) {
                $products = Product::with('recipe.ingredient')->where('is_active', true)
                    ->whereIn('id', array_column($data['items'], 'id'))->get()->keyBy('id');
                $lines = [];
                $subtotal = 0;
                foreach ($data['items'] as $row) {
                    $product = $products[$row['id']] ?? null;
                    if (! $product || ($product->available() !== null && $product->available() < $row['quantity'])) {
                        throw ValidationException::withMessages(['items' => __('Some items are no longer available. Refresh the menu.')]);
                    }
                    $lines[] = [
                        'product_id' => $product->id, 'name_ar' => $product->name_ar, 'name_en' => $product->name_en,
                        'price' => $product->price, 'quantity' => (int) $row['quantity'], 'note' => $row['note'] ?? null,
                    ];
                    $subtotal += $product->price * $row['quantity'];
                }
                $taxRate = (float) Setting::shop()['tax_rate'];
                $tax = (int) round($subtotal * $taxRate / 100);
                $type = $data['order_type'];

                $order = OnlineOrder::create([
                    'token' => $data['token'], 'tracking' => (string) Str::uuid(), 'order_type' => $type,
                    'table_number' => $type === 'dine_in' ? $data['table_number'] : null,
                    'customer_name' => $data['customer_name'] ?? null, 'customer_phone' => $data['customer_phone'] ?? null,
                    'address' => $type === 'delivery' ? $data['address'] : null,
                    'note' => $data['note'] ?? null, 'status' => 'pending',
                    'subtotal' => $subtotal, 'tax_rate' => $taxRate, 'tax' => $tax, 'total' => $subtotal + $tax,
                ]);
                $order->items()->createMany($lines);

                return $order;
            });
        } catch (UniqueConstraintViolationException $e) {
            return $find() ?? throw $e;
        }
    }

    /**
     * Accepting makes the invoice, which takes the ingredients out of stock.
     * The customer pays the prices they saw, even if the menu changed since.
     */
    public function accept(OnlineOrder $order, User $user, string $paymentMethod): OnlineOrder
    {
        return DB::transaction(function () use ($order, $user, $paymentMethod) {
            $locked = $this->lock($order, 'pending');
            $items = $locked->items;
            if ($items->contains(fn ($i) => ! $i->product_id)) {
                throw ValidationException::withMessages(['order' => __('Some products are no longer available')]);
            }

            $invoice = $this->sales->checkout([
                'token' => $locked->token,
                'items' => $items->map(fn ($i) => ['id' => $i->product_id, 'quantity' => $i->quantity, 'note' => $i->note])->all(),
                'payment_method' => $paymentMethod,
                'order_type' => $locked->order_type,
                'table_number' => $locked->table_number,
                'customer_name' => $locked->customer_name,
                'customer_phone' => $locked->customer_phone,
                'note' => Str::limit(implode(' — ', array_filter([$locked->address, $locked->note])), 190) ?: null,
            ], $user, $items->pluck('price', 'product_id')->all(), $locked->tax_rate);

            $locked->update(['status' => 'preparing', 'invoice_id' => $invoice->id, 'handled_by' => $user->id]);

            return $locked;
        }, 3);
    }

    /** Moves to the next step. $from is what the screen showed, so a double click cannot skip a step. */
    public function advance(OnlineOrder $order, string $from): OnlineOrder
    {
        return DB::transaction(function () use ($order, $from) {
            $locked = $this->lock($order, $from);
            if ($from === 'pending' || ! $next = $locked->nextStatus()) {
                throw ValidationException::withMessages(['order' => __('This order was already updated')]);
            }
            $locked->update(['status' => $next]);

            return $locked;
        });
    }

    /** Refuses a new order. Nothing was sold yet, so there is nothing to restore. */
    public function reject(OnlineOrder $order, User $user, string $reason): void
    {
        DB::transaction(function () use ($order, $user, $reason) {
            $this->lock($order, 'pending')->update(['status' => 'rejected', 'reject_reason' => $reason, 'handled_by' => $user->id]);
        });
    }

    private function lock(OnlineOrder $order, string $status): OnlineOrder
    {
        $locked = OnlineOrder::with('items')->lockForUpdate()->findOrFail($order->id);
        if ($locked->status !== $status) {
            throw ValidationException::withMessages(['order' => __('This order was already updated')]);
        }

        return $locked;
    }
}
