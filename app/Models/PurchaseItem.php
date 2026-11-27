<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['purchase_id', 'ingredient_id', 'product_id', 'name', 'unit', 'quantity', 'total'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'total' => 'integer'];
    }
}
