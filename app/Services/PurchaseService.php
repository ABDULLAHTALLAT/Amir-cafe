<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private StockService $stock, private IngredientStockService $ingredients) {}

    /**
     * Saves a supplier invoice, adds its quantities to stock and updates the weighted average cost.
     * Each line: ['target' => 'ingredient:5' | 'product:9', 'quantity' => kg/litre/pieces, 'total' => EGP].
     */
    public function receive(array $data, User $user): Purchase
    {
        if ($existing = Purchase::where('token', $data['token'])->first()) {
            return $existing;
        }

        return DB::transaction(function () use ($data, $user) {
            $purchase = Purchase::create([
                'token' => $data['token'], 'supplier_id' => $data['supplier_id'] ?? null, 'user_id' => $user->id,
                'purchased_at' => $data['purchased_at'], 'note' => $data['note'] ?? null, 'total' => 0,
            ]);
            $reference = 'PO-'.str_pad((string) $purchase->id, 5, '0', STR_PAD_LEFT);
            $sum = 0;

            foreach ($data['lines'] as $line) {
                [$type, $id] = explode(':', $line['target']);
                $total = Money::toCents($line['total']);

                if ($type === 'ingredient') {
                    $item = Ingredient::lockForUpdate()->findOrFail($id);
                    $quantity = (int) round($line['quantity'] * $item->factor());
                    $this->assertPositive($quantity);
                    $value = max(0, $item->stock) * $item->cost_per_unit / $item->factor() + $total;
                    $item->update(['cost_per_unit' => (int) round($value * $item->factor() / (max(0, $item->stock) + $quantity))]);
                    $this->ingredients->move($item, $quantity, 'purchase', $user->id, $reference);
                    $purchase->items()->create(['ingredient_id' => $item->id, 'name' => $item->name_ar, 'unit' => $item->unit, 'quantity' => $quantity, 'total' => $total]);
                } else {
                    $item = Product::lockForUpdate()->where('track_stock', true)->findOrFail($id);
                    if (floor((float) $line['quantity']) != (float) $line['quantity']) {
                        throw ValidationException::withMessages(['lines' => __('Pieces must be whole numbers')]);
                    }
                    $quantity = (int) $line['quantity'];
                    $this->assertPositive($quantity);
                    $value = max(0, $item->stock) * $item->cost + $total;
                    $item->update(['cost' => (int) round($value / (max(0, $item->stock) + $quantity))]);
                    $this->stock->move($item, $quantity, 'purchase', $user->id, $reference);
                    $purchase->items()->create(['product_id' => $item->id, 'name' => $item->name_ar, 'unit' => 'pc', 'quantity' => $quantity, 'total' => $total]);
                }
                $sum += $total;
            }
            $purchase->update(['total' => $sum]);

            return $purchase;
        }, 3);
    }

    private function assertPositive(int $quantity): void
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['lines' => __('Quantity is too small')]);
        }
    }
}
