<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnlineOrder extends Model
{
    public const TYPES = ['dine_in', 'takeaway', 'delivery'];

    public const ACTIVE = ['pending', 'preparing', 'ready', 'on_the_way'];

    protected $fillable = [
        'token', 'tracking', 'order_type', 'table_number', 'customer_name', 'customer_phone', 'address', 'note',
        'status', 'subtotal', 'tax_rate', 'tax', 'total', 'invoice_id', 'handled_by', 'reject_reason',
    ];

    protected function casts(): array
    {
        return ['subtotal' => 'integer', 'tax_rate' => 'float', 'tax' => 'integer', 'total' => 'integer'];
    }

    public function items()
    {
        return $this->hasMany(OnlineOrderItem::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function number(): string
    {
        return '#'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /** The steps this order goes through. Takeaway waits at the counter; the others travel to the customer. */
    public function steps(): array
    {
        return ['pending', 'preparing', $this->order_type === 'takeaway' ? 'ready' : 'on_the_way', 'completed'];
    }

    public function nextStatus(): ?string
    {
        $index = array_search($this->status, $this->steps(), true);

        return $index === false ? null : ($this->steps()[$index + 1] ?? null);
    }

    /** Translation key for a status as it applies to this kind of order. */
    public function statusKey(string $status): string
    {
        return in_array($status, ['on_the_way', 'completed'], true) ? "online.{$status}.{$this->order_type}" : "online.{$status}";
    }
}
