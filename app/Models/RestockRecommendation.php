<?php

namespace App\Models;

use App\Enums\RestockStatus;
use Database\Factories\RestockRecommendationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestockRecommendation extends Model
{
    /** @use HasFactory<RestockRecommendationFactory> */
    use HasFactory;

    protected $table = 'restock_recommendations';

    protected $primaryKey = 'recommendation_id';

    protected $fillable = [
        'item_id',
        'purchase_order_id',
        'generated_at',
        'predicted_demand_30d',
        'predicted_filter_life',
        'recommended_packs',
        'model_version',
        'recommendation_status',
    ];

    protected function casts(): array
    {
        return [
            'generated_at' => 'datetime',
            'predicted_demand_30d' => 'integer',
            'predicted_filter_life' => 'integer',
            'recommended_packs' => 'integer',
            'recommendation_status' => RestockStatus::class,
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(SupplyItem::class, 'item_id', 'item_id');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id', 'po_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('recommendation_status', RestockStatus::PENDING);
    }

    public function scopeLatestPerItem(Builder $query): Builder
    {
        return $query->whereIn('recommendation_id', function ($sub) {
            $sub->selectRaw('MAX(recommendation_id)')
                ->from('restock_recommendations')
                ->groupBy('item_id');
        });
    }

    public function scopeLatestPendingPerItem(Builder $query): Builder
    {
        return $query
            ->pending()
            ->whereNull('purchase_order_id')
            ->where('recommended_packs', '>', 0)
            ->whereIn('recommendation_id', function ($sub) {
                $sub->selectRaw('MAX(recommendation_id)')
                    ->from('restock_recommendations')
                    ->groupBy('item_id');
            });
    }
}
