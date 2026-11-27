<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['category_id', 'name_ar', 'name_en', 'icon', 'price', 'cost', 'track_stock', 'stock', 'low_stock_at', 'is_active'];

    protected function casts(): array
    {
        return [
            'price' => 'integer', 'cost' => 'integer', 'stock' => 'integer', 'low_stock_at' => 'integer',
            'track_stock' => 'boolean', 'is_active' => 'boolean',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('track_stock', true)->where('is_active', true)->whereColumn('stock', '<=', 'low_stock_at');
    }

    public function getNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : $this->name_en;
    }
}
