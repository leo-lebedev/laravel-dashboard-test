<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_SHIPPED = 'shipped';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PROCESSING,
        self::STATUS_SHIPPED,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    public const TERMINAL_STATUSES = [self::STATUS_COMPLETED, self::STATUS_CANCELLED];

    protected $fillable = [
        'client_id',
        'user_id',
        'status',
        'total',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function paidTotal(): float
    {
        return (float) $this->payments()->where('status', 'paid')->sum('amount');
    }

    /**
     * Return reserved stock to products and log release movements.
     * Caller must ensure the order has not already been cancelled
     * (stock restored on cancellation).
     */
    public function restoreStock(?User $user = null): void
    {
        foreach ($this->items()->with('product')->get() as $item) {
            $product = $item->product;

            if (! $product) {
                continue;
            }

            $product->increment('stock', $item->quantity);
            $product->refresh();

            StockMovement::create([
                'product_id' => $product->id,
                'order_id' => $this->id,
                'user_id' => $user?->id,
                'type' => StockMovement::TYPE_RELEASE,
                'quantity' => $item->quantity,
                'stock_after' => $product->stock,
                'note' => "Возврат резерва по заказу #{$this->id}",
            ]);
        }
    }
}
