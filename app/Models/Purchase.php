<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    protected $fillable = ['token', 'supplier_id', 'user_id', 'purchased_at', 'total', 'note'];

    protected function casts(): array
    {
        return ['purchased_at' => 'date', 'total' => 'integer'];
    }

    public function items()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
