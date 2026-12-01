<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use Database\Factories\SalesOrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SalesOrder extends Model
{
    /** @use HasFactory<SalesOrderFactory> */
    use HasFactory;

    protected $table = 'sales_orders';

    protected $primaryKey = 'order_id';

    protected $fillable = [
        'invoice_no',
        'customer_id',
        'processed_by_employee_id',
        'order_date',
        'order_type',
        'order_status',
        'delivery_address',
        'payment_method',
        'paid_at',
        'total_amount',
        'paid_amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'datetime',
            'order_type' => OrderType::class,
            'order_status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'paid_at' => 'datetime',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'customer_id');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'processed_by_employee_id', 'employee_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class, 'order_id', 'order_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class, 'order_id', 'order_id');
    }

    public function journal(): HasOne
    {
        return $this->hasOne(FinancialJournal::class, 'sales_order_id', 'order_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(GallonLedgerEntry::class, 'order_id', 'order_id');
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('order_status', OrderStatus::PAID);
    }

    public function isPaid(): bool
    {
        return $this->order_status === OrderStatus::PAID;
    }

    public function change(): float
    {
        return (float) $this->paid_amount - (float) $this->total_amount;
    }

    public static function nextInvoiceNo(): string
    {
        $prefix = 'INV-'.now()->format('Ym').'-';
        $last = static::query()
            ->where('invoice_no', 'like', $prefix.'%')
            ->orderByDesc('invoice_no')
            ->value('invoice_no');

        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
