<?php

namespace App\Models;

use Database\Factories\SupplyItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplyItem extends Model
{
    /** @use HasFactory<SupplyItemFactory> */
    use HasFactory;

    protected $table = 'supply_items';

    protected $primaryKey = 'item_id';

    protected $fillable = [
        'supplier_id',
        'item_name',
        'item_category',
        'pack_size',
        'stock_qty',
        'reorder_point',
        'service_life_days',
        'unit_cost',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'pack_size' => 'integer',
            'stock_qty' => 'integer',
            'reorder_point' => 'integer',
            'service_life_days' => 'integer',
            'unit_cost' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }

    public function poLines(): HasMany
    {
        return $this->hasMany(PoLine::class, 'item_id', 'item_id');
    }

    public function defectReports(): HasMany
    {
        return $this->hasMany(DefectReport::class, 'item_id', 'item_id');
    }

    public function restockRecommendations(): HasMany
    {
        return $this->hasMany(RestockRecommendation::class, 'item_id', 'item_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeBelowReorderPoint(Builder $query): Builder
    {
        return $query->whereColumn('stock_qty', '<=', 'reorder_point');
    }

    public function isCritical(): bool
    {
        return $this->stock_qty <= $this->reorder_point;
    }

    public function baseUnitLabel(): string
    {
        return match ($this->item_category) {
            'TUTUP' => 'tutup',
            'FILTER' => 'filter',
            'GALON' => 'galon',
            'SEGEL' => 'segel',
            default => 'unit',
        };
    }
}
