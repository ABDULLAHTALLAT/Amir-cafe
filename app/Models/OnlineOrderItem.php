<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnlineOrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['online_order_id', 'product_id', 'name_ar', 'name_en', 'price', 'quantity', 'note'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'quantity' => 'integer'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function getNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : $this->name_en;
    }
}
