<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Database\Factories\DeliveryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Delivery extends Model
{
    /** @use HasFactory<DeliveryFactory> */
    use HasFactory;

    protected $table = 'deliveries';

    protected $primaryKey = 'delivery_id';

    protected $fillable = [
        'route_id',
        'order_id',
        'sequence_no',
        'delivery_status',
        'assigned_at',
        'delivered_at',
        'actual_qty_delivered',
        'actual_qty_returned',
        'report_received_via',
        'reported_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'delivery_status' => DeliveryStatus::class,
            'assigned_at' => 'datetime',
            'delivered_at' => 'datetime',
            'reported_at' => 'datetime',
            'actual_qty_delivered' => 'integer',
            'actual_qty_returned' => 'integer',
        ];
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(DeliveryRoute::class, 'route_id', 'route_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'order_id', 'order_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(DeliveryReceipt::class, 'delivery_id', 'delivery_id');
    }

    public function ledgerEntry(): HasOne
    {
        return $this->hasOne(GallonLedgerEntry::class, 'delivery_id', 'delivery_id');
    }

    public function scopePendingReport(Builder $query): Builder
    {
        return $query->where('delivery_status', DeliveryStatus::ASSIGNED);
    }

    public function isDelivered(): bool
    {
        return $this->delivery_status === DeliveryStatus::DELIVERED;
    }

    public function hasLedger(): bool
    {
        return $this->ledgerEntry()->exists();
    }

    /**
     * Jumlah galon yang direncanakan pada nota (quantity baris order).
     */
    public function plannedGallons(): int
    {
        return (int) $this->order?->lines()->sum('quantity');
    }
}
