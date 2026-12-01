<?php

namespace App\Models;

use App\Enums\PurchaseOrderStatus;
use Database\Factories\PurchaseOrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PurchaseOrder extends Model
{
    /** @use HasFactory<PurchaseOrderFactory> */
    use HasFactory;

    protected $table = 'purchase_orders';

    protected $primaryKey = 'po_id';

    protected $fillable = [
        'po_no',
        'supplier_id',
        'created_by_employee_id',
        'po_date',
        'expected_date',
        'po_status',
        'received_date',
        'total_amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'po_date' => 'date',
            'expected_date' => 'date',
            'received_date' => 'datetime',
            'po_status' => PurchaseOrderStatus::class,
            'total_amount' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id', 'employee_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PoLine::class, 'po_id', 'po_id');
    }

    public function journal(): HasOne
    {
        return $this->hasOne(FinancialJournal::class, 'purchase_order_id', 'po_id');
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(RestockRecommendation::class, 'purchase_order_id', 'po_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('po_status', [
            PurchaseOrderStatus::DRAFT,
            PurchaseOrderStatus::ISSUED,
            PurchaseOrderStatus::PARTIALLY_RECEIVED,
        ]);
    }

    public function isFullyReceived(): bool
    {
        return $this->po_status === PurchaseOrderStatus::RECEIVED;
    }

    public static function nextPoNo(): string
    {
        $prefix = 'PO-'.now()->format('Ym').'-';
        $last = static::query()
            ->where('po_no', 'like', $prefix.'%')
            ->orderByDesc('po_no')
            ->value('po_no');

        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
