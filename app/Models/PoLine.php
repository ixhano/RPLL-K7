<?php

namespace App\Models;

use Database\Factories\PoLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoLine extends Model
{
    /** @use HasFactory<PoLineFactory> */
    use HasFactory;

    protected $table = 'po_lines';

    protected $fillable = [
        'po_id',
        'item_id',
        'qty_ordered',
        'pack_size_snapshot',
        'pack_price',
        'qty_received',
    ];

    protected function casts(): array
    {
        return [
            'qty_ordered' => 'integer',
            'pack_size_snapshot' => 'integer',
            'qty_received' => 'integer',
            'pack_price' => 'decimal:2',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id', 'po_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(SupplyItem::class, 'item_id', 'item_id');
    }

    public function lineTotal(): float
    {
        return (float) $this->qty_ordered * (float) $this->pack_price;
    }

    public function isFullyReceived(): bool
    {
        return $this->qty_received >= $this->qty_ordered;
    }
}
