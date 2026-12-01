<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    protected $table = 'customers';

    protected $primaryKey = 'customer_id';

    protected $fillable = [
        'customer_name',
        'phone',
        'address',
        'customer_type',
        'registered_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'registered_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class, 'customer_id', 'customer_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(GallonLedgerEntry::class, 'customer_id', 'customer_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Saldo galon = total galon diserahkan - total galon kembali.
     * Dihitung dari ledger, tidak disimpan sebagai kolom agar tidak bisa tidak konsisten.
     */
    public function gallonBalance(): int
    {
        $totals = $this->ledgerEntries()
            ->selectRaw('COALESCE(SUM(qty_delivered), 0) as delivered, COALESCE(SUM(qty_returned), 0) as returned')
            ->first();

        return (int) ($totals->delivered ?? 0) - (int) ($totals->returned ?? 0);
    }
}
