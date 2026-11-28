<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The only place that changes product stock, so every change is logged. */
class StockService
{
    public function move(Product $product, int $quantity, string $type, ?int $userId, ?string $note = null, ?int $invoiceId = null): StockMovement
    {
        return DB::transaction(function () use ($product, $quantity, $type, $userId, $note, $invoiceId) {
            // Conditional update: stock can never go below zero, even with two cashiers at once.
            $query = Product::whereKey($product->id);
            if ($quantity < 0) {
                $query->where('stock', '>=', -$quantity);
            }

            if ($query->increment('stock', $quantity) === 0) {
                throw ValidationException::withMessages([
                    'stock' => __('Not enough stock for :name', ['name' => $product->name]),
                ]);
            }

            return StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $userId,
                'invoice_id' => $invoiceId,
                'type' => $type,
                'quantity' => $quantity,
                'balance_after' => Product::whereKey($product->id)->value('stock'),
                'note' => $note,
            ]);
        });
    }
}
