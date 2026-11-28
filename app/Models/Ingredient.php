<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    public const KINDS = ['bean', 'dairy', 'powder', 'syrup', 'tea', 'fruit', 'other'];

    public const UNITS = ['g', 'ml', 'pc'];

    protected $fillable = ['name_ar', 'name_en', 'kind', 'unit', 'stock', 'low_stock_at', 'cost_per_unit'];

    protected function casts(): array
    {
        return ['stock' => 'integer', 'low_stock_at' => 'integer', 'cost_per_unit' => 'integer'];
    }

    public function recipeItems()
    {
        return $this->hasMany(RecipeItem::class);
    }

    public function movements()
    {
        return $this->hasMany(IngredientMovement::class);
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('stock', '<=', 'low_stock_at');
    }

    public function getNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : $this->name_en;
    }

    /** Base units in one purchase unit: 1000 g per kg, 1000 ml per litre, 1 per piece. */
    public static function factorFor(string $unit): int
    {
        return $unit === 'pc' ? 1 : 1000;
    }

    public function factor(): int
    {
        return self::factorFor($this->unit);
    }

    /** Cost in piasters of a quantity given in base units. */
    public function costOf(int $quantity): int
    {
        return (int) round($quantity * $this->cost_per_unit / $this->factor());
    }

    /** Stock shown in kg, litres or pieces. */
    public function displayStock(): string
    {
        return self::display($this->stock, $this->unit);
    }

    public static function display(int $quantity, string $unit): string
    {
        $value = $quantity / self::factorFor($unit);

        return rtrim(rtrim(number_format($value, 3), '0'), '.').' '.__('unit.'.$unit);
    }
}
