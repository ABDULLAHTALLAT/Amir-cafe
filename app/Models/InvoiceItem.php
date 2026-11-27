<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['invoice_id', 'product_id', 'name_ar', 'name_en', 'price', 'cost', 'quantity', 'total', 'tracked', 'note'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'cost' => 'integer', 'quantity' => 'integer', 'total' => 'integer', 'tracked' => 'boolean'];
    }

    public function ingredients()
    {
        return $this->hasMany(InvoiceItemIngredient::class);
    }

    public function getNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : $this->name_en;
    }
}
