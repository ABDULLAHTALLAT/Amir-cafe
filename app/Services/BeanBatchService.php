<?php

namespace App\Services;

use App\Models\BeanBatch;
use App\Models\Ingredient;
use App\Models\IngredientMovement;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BeanBatchService
{
    public function __construct(private IngredientStockService $stock) {}

    /** Starts following a bag. Opening a bag does not change stock: the beans are still in the shop. */
    public function open(Ingredient $bean, int $grams, User $user): BeanBatch
    {
        return DB::transaction(function () use ($bean, $grams, $user) {
            $locked = Ingredient::lockForUpdate()->findOrFail($bean->id);
            if (BeanBatch::where('open_key', $locked->id)->exists()) {
                throw ValidationException::withMessages(['weight' => __('This bean already has an open bag')]);
            }
            if ($grams > $locked->stock) {
                throw ValidationException::withMessages(['weight' => __('The bag is heavier than the stock. Record the purchase first.')]);
            }

            return BeanBatch::create([
                'ingredient_id' => $locked->id, 'user_id' => $user->id, 'open_key' => $locked->id, 'weight' => $grams,
                'start_movement_id' => (int) IngredientMovement::where('ingredient_id', $locked->id)->max('id'),
            ]);
        });
    }

    /** Cups and grams since the bag was opened, taken from the real stock movements. */
    public function progress(BeanBatch $batch): array
    {
        $moves = IngredientMovement::where('ingredient_id', $batch->ingredient_id)->where('id', '>', $batch->start_movement_id);

        $drinks = InvoiceItem::join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->join('invoice_item_ingredients as used', 'used.invoice_item_id', '=', 'invoice_items.id')
            ->where('invoices.status', 'paid')
            ->where('used.ingredient_id', $batch->ingredient_id)
            ->whereIn('invoices.id', (clone $moves)->where('type', 'sale')->select('invoice_id'))
            ->selectRaw('invoice_items.name_ar, invoice_items.name_en, sum(invoice_items.quantity) as qty, sum(used.quantity) as grams')
            ->groupBy('invoice_items.name_ar', 'invoice_items.name_en')->orderByDesc('qty')->get();

        return [
            'drinks' => $drinks,
            'cups' => (int) $drinks->sum('qty'),
            'sold_grams' => (int) $drinks->sum('grams'),
            // Waste and stock count shortages already entered by hand, so they are not counted twice.
            'recorded_loss' => -(int) (clone $moves)->whereIn('type', ['waste', 'count'])->sum('quantity'),
        ];
    }

    /** Weighs what is left. Any loss not recorded yet is saved as waste. */
    public function close(BeanBatch $batch, int $leftover, User $user): BeanBatch
    {
        return DB::transaction(function () use ($batch, $leftover, $user) {
            $locked = BeanBatch::lockForUpdate()->findOrFail($batch->id);
            if ($locked->closed_at) {
                throw ValidationException::withMessages(['leftover' => __('This bag is already closed')]);
            }
            if ($leftover > $locked->weight) {
                throw ValidationException::withMessages(['leftover' => __('What is left cannot be more than the bag')]);
            }
            $bean = Ingredient::lockForUpdate()->findOrFail($locked->ingredient_id);
            $progress = $this->progress($locked);
            $unrecorded = max(0, $locked->weight - $leftover - $progress['sold_grams'] - $progress['recorded_loss']);
            if ($unrecorded > 0) {
                $this->stock->move($bean, -$unrecorded, 'waste', $user->id, __('Bean bag').' #'.$locked->id);
            }
            $locked->update([
                'leftover' => $leftover, 'sold_grams' => $progress['sold_grams'], 'cups' => $progress['cups'],
                'recorded_loss' => $progress['recorded_loss'], 'closing_loss' => $unrecorded,
                'closed_at' => now(), 'open_key' => null,
            ]);

            return $locked;
        });
    }
}
