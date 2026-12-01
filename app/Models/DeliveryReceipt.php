<?php

namespace App\Models;

use App\Enums\UploadStatus;
use App\Enums\ValidationStatus;
use Database\Factories\DeliveryReceiptFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryReceipt extends Model
{
    /** @use HasFactory<DeliveryReceiptFactory> */
    use HasFactory;

    protected $table = 'delivery_receipts';

    protected $primaryKey = 'receipt_id';

    protected $fillable = [
        'delivery_id',
        'photo_path',
        'captured_at',
        'upload_status',
        'uploaded_at',
        'uploaded_by_employee_id',
        'validation_status',
        'extracted_text',
        'extracted_total',
        'ocr_confidence',
        'validated_at',
        'validation_note',
        'validated_by_employee_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'captured_at' => 'datetime',
            'uploaded_at' => 'datetime',
            'validated_at' => 'datetime',
            'upload_status' => UploadStatus::class,
            'validation_status' => ValidationStatus::class,
            'extracted_total' => 'decimal:2',
            'ocr_confidence' => 'decimal:2',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class, 'delivery_id', 'delivery_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'uploaded_by_employee_id', 'employee_id');
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'validated_by_employee_id', 'employee_id');
    }

    public function scopeNeedsReview(Builder $query): Builder
    {
        return $query->where('validation_status', ValidationStatus::NEEDS_REVIEW);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereIn('validation_status', [
            ValidationStatus::PENDING,
            ValidationStatus::PROCESSING,
        ]);
    }

    /**
     * Selisih total struk hasil OCR terhadap total nota.
     */
    public function difference(): ?float
    {
        if ($this->extracted_total === null) {
            return null;
        }

        return (float) $this->extracted_total - (float) $this->delivery?->order?->total_amount;
    }
}
