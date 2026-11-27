<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    public const CATEGORIES = ['rent', 'salaries', 'electricity', 'water', 'maintenance', 'supplies', 'other'];

    protected $fillable = ['user_id', 'shift_id', 'category', 'amount', 'spent_at', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'spent_at' => 'date'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
