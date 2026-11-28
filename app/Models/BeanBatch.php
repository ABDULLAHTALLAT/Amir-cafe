<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BeanBatch extends Model
{
    protected $fillable = [
        'ingredient_id', 'user_id', 'open_key', 'weight', 'start_movement_id', 'leftover',
        'sold_grams', 'cups', 'recorded_loss', 'closing_loss', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'integer', 'leftover' => 'integer', 'sold_grams' => 'integer', 'cups' => 'integer',
            'recorded_loss' => 'integer', 'closing_loss' => 'integer', 'closed_at' => 'datetime',
        ];
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }

    /** Grams taken out of the bag. Known only after weighing what is left. */
    public function usedGrams(): ?int
    {
        return $this->closed_at ? $this->weight - $this->leftover : null;
    }

    /** Everything taken from the bag that did not go into a sold cup. Negative means less was used than the recipes say. */
    public function wasteGrams(): ?int
    {
        return $this->closed_at ? $this->usedGrams() - $this->sold_grams : null;
    }

    /** The real number of cups one kilo made, waste included. */
    public function cupsPerKilo(): ?float
    {
        return $this->usedGrams() > 0 ? round($this->cups * 1000 / $this->usedGrams(), 1) : null;
    }
}
