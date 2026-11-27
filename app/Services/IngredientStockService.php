<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\IngredientMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The only place that changes ingredient stock, so every gram is logged. */
class IngredientStockService
{
    public function move(Ingredient $ingredient, int $quantity, string $type, ?int $userId, ?string $note = null, ?int $invoiceId = null): IngredientMovement
    {
        return DB::transaction(function () use ($ingredient, $quantity, $type, $userId, $note, $invoiceId) {
            $query = Ingredient::whereKey($ingredient->id);
            if ($quantity < 0) {
                $query->where('stock', '>=', -$quantity);
            }

            if ($quantity !== 0 && $query->increment('stock', $quantity) === 0) {
                throw ValidationException::withMessages([
                    'stock' => __('Not enough stock for :name', ['name' => $ingredient->name]),
                ]);
            }

            return IngredientMovement::create([
                'ingredient_id' => $ingredient->id,
                'user_id' => $userId,
                'invoice_id' => $invoiceId,
                'type' => $type,
                'quantity' => $quantity,
                'balance_after' => Ingredient::whereKey($ingredient->id)->value('stock'),
                'value' => $ingredient->costOf($quantity),
                'note' => $note,
            ]);
        });
    }
}
