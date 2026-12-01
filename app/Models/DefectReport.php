<?php

namespace App\Models;

use App\Enums\CompensationStatus;
use App\Enums\DefectSource;
use Database\Factories\DefectReportFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DefectReport extends Model
{
    /** @use HasFactory<DefectReportFactory> */
    use HasFactory;

    protected $table = 'defect_reports';

    protected $primaryKey = 'defect_id';

    protected $fillable = [
        'item_id',
        'customer_id',
        'recorded_by_employee_id',
        'report_date',
        'defect_source',
        'defect_type',
        'quantity',
        'action_taken',
        'compensation_status',
        'compensation_amount',
        'compensation_paid_at',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'defect_source' => DefectSource::class,
            'compensation_status' => CompensationStatus::class,
            'compensation_paid_at' => 'datetime',
            'quantity' => 'integer',
            'compensation_amount' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(SupplyItem::class, 'item_id', 'item_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'customer_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'recorded_by_employee_id', 'employee_id');
    }

    public function journal(): HasOne
    {
        return $this->hasOne(FinancialJournal::class, 'defect_report_id', 'defect_id');
    }

    public function scopeAwaitingCompensation(Builder $query): Builder
    {
        return $query->where('compensation_status', CompensationStatus::PENDING);
    }

    /**
     * Kerusakan internal tidak boleh dibebankan ke pelanggan.
     */
    public function isChargeableToCustomer(): bool
    {
        return $this->defect_source !== DefectSource::INTERNAL;
    }
}
