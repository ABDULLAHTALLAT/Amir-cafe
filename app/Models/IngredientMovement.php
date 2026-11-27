<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IngredientMovement extends Model
{
    protected $fillable = ['ingredient_id', 'user_id', 'invoice_id', 'type', 'quantity', 'balance_after', 'value', 'note'];

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
