<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $fillable = ['user_id', 'open_key', 'opening_cash', 'expected_cash', 'counted_cash', 'closed_at', 'note'];

    protected function casts(): array
    {
        return ['opening_cash' => 'integer', 'expected_cash' => 'integer', 'counted_cash' => 'integer', 'closed_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    /** Off by default: shifts are only a record and change nothing else until switched on in Settings. */
    public static function enabled(): bool
    {
        return Setting::shop()['shifts_enabled'] === '1';
    }

    public static function openFor(int $userId): ?self
    {
        return self::where('open_key', $userId)->first();
    }

    /** Cash that should be in the drawer: opening + cash sales - expenses paid from it. */
    public function expectedNow(): int
    {
        return $this->opening_cash
            + (int) $this->invoices()->where('status', 'paid')->where('payment_method', 'cash')->sum('total')
            - (int) $this->expenses()->sum('amount');
    }
}
