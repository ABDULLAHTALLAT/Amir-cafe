<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
        'token', 'number', 'user_id', 'customer_name', 'customer_phone', 'payment_method', 'subtotal', 'discount',
        'tax_rate', 'tax', 'total', 'paid', 'change_due', 'status', 'voided_by', 'voided_at', 'void_reason', 'shift_id', 'order_type', 'table_number', 'note',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer', 'discount' => 'integer', 'tax' => 'integer', 'total' => 'integer',
            'paid' => 'integer', 'change_due' => 'integer', 'tax_rate' => 'float', 'voided_at' => 'datetime',
        ];
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isVoid(): bool
    {
        return $this->status === 'void';
    }
}
