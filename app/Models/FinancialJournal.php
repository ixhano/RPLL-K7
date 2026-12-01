<?php

namespace App\Models;

use App\Enums\JournalType;
use Database\Factories\FinancialJournalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialJournal extends Model
{
    /** @use HasFactory<FinancialJournalFactory> */
    use HasFactory;

    protected $table = 'financial_journals';

    protected $primaryKey = 'journal_id';

    protected $fillable = [
        'journal_date',
        'journal_type',
        'amount',
        'description',
        'sales_order_id',
        'purchase_order_id',
        'defect_report_id',
    ];

    protected function casts(): array
    {
        return [
            'journal_date' => 'datetime',
            'journal_type' => JournalType::class,
            'amount' => 'decimal:2',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id', 'order_id');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id', 'po_id');
    }

    public function defectReport(): BelongsTo
    {
        return $this->belongsTo(DefectReport::class, 'defect_report_id', 'defect_id');
    }

    public function scopeIncome(Builder $query): Builder
    {
        return $query->where('journal_type', JournalType::INCOME);
    }

    public function scopeExpense(Builder $query): Builder
    {
        return $query->where('journal_type', JournalType::EXPENSE);
    }

    public function scopeBetween(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('journal_date', [$from.' 00:00:00', $to.' 23:59:59']);
    }
}
