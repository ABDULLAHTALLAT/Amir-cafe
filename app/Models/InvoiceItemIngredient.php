<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItemIngredient extends Model
{
    public $timestamps = false;

    protected $fillable = ['invoice_item_id', 'ingredient_id', 'quantity'];

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }
}
