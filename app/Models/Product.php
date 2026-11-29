<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = ['category_id', 'name_ar', 'name_en', 'icon', 'price', 'cost', 'track_stock', 'stock', 'low_stock_at', 'is_active', 'image', 'description_ar', 'description_en'];

    protected function casts(): array
    {
        return [
            'price' => 'integer', 'cost' => 'integer', 'stock' => 'integer', 'low_stock_at' => 'integer',
            'track_stock' => 'boolean', 'is_active' => 'boolean',
        ];
    }

    /** The picture shipped with the project for a sample product, if there is one. */
    public static function sampleImage(string $nameEn): ?string
    {
        $path = 'img/products/'.Str::slug($nameEn).'.webp';

        return is_file(public_path($path)) ? $path : null;
    }

    /** @return array{description_ar?: string, description_en?: string} Ready text for a sample product. */
    public static function sampleDescription(string $nameEn): array
    {
        static $all = null;
        $all ??= require database_path('data/descriptions.php');
        $text = $all[preg_replace('/ (Single|Double)$/', '', $nameEn)] ?? null;

        return $text ? ['description_ar' => $text[0], 'description_en' => $text[1]] : [];
    }

    public function imageUrl(): string
    {
        return asset($this->image ?: 'img/products/placeholder.webp');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function recipe()
    {
        return $this->hasMany(RecipeItem::class);
    }

    /** How many can be made now, or null when the product is not limited by stock. Needs recipe.ingredient loaded. */
    public function available(): ?int
    {
        if ($this->recipe->isNotEmpty()) {
            return (int) $this->recipe->min(fn (RecipeItem $r) => intdiv(max(0, $r->ingredient->stock), max(1, $r->quantity)));
        }

        return $this->track_stock ? $this->stock : null;
    }

    /** Cost of one unit in piasters: from the recipe when there is one. */
    public function unitCost(): int
    {
        return $this->recipe->isNotEmpty()
            ? (int) $this->recipe->sum(fn (RecipeItem $r) => $r->ingredient->costOf($r->quantity))
            : $this->cost;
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
