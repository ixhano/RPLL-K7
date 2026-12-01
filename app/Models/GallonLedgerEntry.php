<?php

namespace App\Models;

use Database\Factories\GallonLedgerEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GallonLedgerEntry extends Model
{
    /** @use HasFactory<GallonLedgerEntryFactory> */
    use HasFactory;

    protected $table = 'gallon_ledger_entries';

    protected $primaryKey = 'ledger_id';

    protected $fillable = [
        'customer_id',
        'delivery_id',
        'order_id',
        'entry_date',
        'qty_delivered',
        'qty_returned',
        'recorded_by_employee_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'qty_delivered' => 'integer',
            'qty_returned' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'customer_id');
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class, 'delivery_id', 'delivery_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'order_id', 'order_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'recorded_by_employee_id', 'employee_id');
    }

    public function netChange(): int
    {
        return $this->qty_delivered - $this->qty_returned;
    }
}
