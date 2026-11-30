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
        'customer_id', 'lat', 'lng', 'prep_minutes', 'delivery_minutes', 'accepted_at', 'dispatched_at', 'completed_at',
        'driver_name', 'driver_phone', 'driver_token', 'driver_lat', 'driver_lng', 'driver_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer', 'tax_rate' => 'float', 'tax' => 'integer', 'total' => 'integer',
            'lat' => 'float', 'lng' => 'float', 'driver_lat' => 'float', 'driver_lng' => 'float',
            'prep_minutes' => 'integer', 'delivery_minutes' => 'integer',
            'accepted_at' => 'datetime', 'dispatched_at' => 'datetime', 'completed_at' => 'datetime', 'driver_seen_at' => 'datetime',
        ];
    }

    public function items()
    {
        return $this->hasMany(OnlineOrderItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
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

    /** Seconds passed and expected for the step that has a time estimate; the server clock is the only one used. */
    public function timing(): ?array
    {
        [$since, $minutes] = match (true) {
            $this->status === 'preparing' => [$this->accepted_at, $this->prep_minutes],
            $this->status === 'on_the_way' && $this->order_type === 'delivery' => [$this->dispatched_at, $this->delivery_minutes],
            default => [null, null],
        };

        return $since && $minutes
            ? ['elapsed' => max(0, now()->getTimestamp() - $since->getTimestamp()), 'total' => $minutes * 60]
            : null;
    }

    /** Minutes until the order should reach the customer. Zero means it is later than expected. */
    public function etaMinutes(): ?int
    {
        if (! $timing = $this->timing()) {
            return null;
        }
        $left = $timing['total'] - $timing['elapsed'];
        if ($left <= 0) {
            return 0;
        }
        if ($this->status === 'preparing' && $this->order_type === 'delivery') {
            $left += (int) $this->delivery_minutes * 60;
        }

        return (int) ceil($left / 60);
    }

    /** What the customer may see about the delivery person, only while the order is on the way. */
    public function driver(): ?array
    {
        if ($this->order_type !== 'delivery' || $this->status !== 'on_the_way') {
            return null;
        }

        return [
            'name' => $this->driver_name, 'phone' => $this->driver_phone,
            'lat' => $this->driver_lat, 'lng' => $this->driver_lng,
            'seen_seconds' => $this->driver_seen_at ? max(0, now()->getTimestamp() - $this->driver_seen_at->getTimestamp()) : null,
        ];
    }

    /** Translation key for a status as it applies to this kind of order. */
    public function statusKey(string $status): string
    {
        return in_array($status, ['on_the_way', 'completed'], true) ? "online.{$status}.{$this->order_type}" : "online.{$status}";
    }
}
