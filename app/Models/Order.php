<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'hold' => 'On hold',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        'returned' => 'Returned',
    ];

    public const STATUS_COLORS = [
        'pending' => 'yellow',
        'hold' => 'orange',
        'confirmed' => 'azure',
        'processing' => 'indigo',
        'shipped' => 'purple',
        'delivered' => 'green',
        'cancelled' => 'red',
        'returned' => 'secondary',
    ];

    /** Statuses where the items are back on the shelf. */
    public const RELEASED = ['cancelled', 'returned'];

    public const PAYMENT_METHODS = ['cod' => 'Cash on delivery', 'bkash' => 'bKash', 'nagad' => 'Nagad'];

    public const COURIERS = ['steadfast' => 'Steadfast', 'pathao' => 'Pathao', 'carrybee' => 'Carrybee', 'manual' => 'Own delivery / other'];

    /** Status keys, in workflow order. */
    public static function statuses(): array
    {
        return array_keys(self::STATUSES);
    }

    /** Payment methods switched on in Settings > Store and checkout. */
    public static function enabledPaymentMethods(): array
    {
        return array_filter(self::PAYMENT_METHODS, fn ($label, $key) => $key === 'cod' || setting($key.'_enabled') === '1', ARRAY_FILTER_USE_BOTH);
    }

    public function getCourierLabelAttribute(): ?string
    {
        return $this->courier ? (self::COURIERS[$this->courier] ?? ucfirst($this->courier)) : null;
    }

    /** Public tracking page on the courier's website, when one exists. */
    public function getCourierTrackingUrlAttribute(): ?string
    {
        return match ($this->courier) {
            'steadfast' => $this->tracking_code ? 'https://steadfast.com.bd/t/'.$this->tracking_code : null,
            'pathao' => $this->consignment_id ? 'https://merchant.pathao.com/tracking?consignment_id='.$this->consignment_id.'&phone='.$this->phone : null,
            default => null,
        };
    }

    protected $guarded = ['id'];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'courier_fee' => 'decimal:2',
        'courier_sent_at' => 'datetime',
        'assigned_at' => 'datetime',
    ];

    /** Call center agent working this order. */
    public function agent()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function comments()
    {
        return $this->hasMany(OrderComment::class)->latest();
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function histories()
    {
        return $this->hasMany(OrderHistory::class)->latest('id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUS_COLORS[$this->status] ?? 'secondary';
    }

    public function getPaymentLabelAttribute(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? strtoupper($this->payment_method);
    }

    public static function nextNumber(): string
    {
        do {
            $number = 'SB'.now()->format('ymd').random_int(1000, 9999);
        } while (static::where('order_number', $number)->exists());
        return $number;
    }

    /**
     * Change status, keeping stock in sync: stock returns to the shelf when an
     * order is cancelled or returned, and is taken again if it is reopened.
     */
    public function changeStatus(string $status, ?string $note = null, ?int $userId = null): void
    {
        if (! isset(self::STATUSES[$status])) {
            return;
        }
        DB::transaction(function () use ($status, $note, $userId) {
            $wasReleased = in_array($this->status, self::RELEASED, true);
            $nowReleased = in_array($status, self::RELEASED, true);
            if ($wasReleased !== $nowReleased) {
                foreach ($this->items as $item) {
                    if ($item->product) {
                        $nowReleased
                            ? $item->product->increment('stock', $item->qty, ['sold' => DB::raw('GREATEST(sold - '.(int) $item->qty.', 0)')])
                            : $item->product->decrement('stock', $item->qty, ['sold' => DB::raw('sold + '.(int) $item->qty)]);
                    }
                }
            }
            if ($status !== $this->status || $note) {
                $this->histories()->create(['status' => $status, 'note' => $note, 'user_id' => $userId]);
            }
            $this->status = $status;
            if ($status === 'delivered' && $this->payment_method === 'cod') {
                $this->payment_status = 'paid';
            }
            $this->save();
        });
    }
}
