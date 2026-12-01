<?php

namespace App\Models;

use Database\Factories\DeliveryRouteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryRoute extends Model
{
    /** @use HasFactory<DeliveryRouteFactory> */
    use HasFactory;

    protected $table = 'delivery_routes';

    protected $primaryKey = 'route_id';

    protected $fillable = [
        'driver_employee_id',
        'route_date',
        'route_name',
        'route_status',
    ];

    protected function casts(): array
    {
        return [
            'route_date' => 'date',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'driver_employee_id', 'employee_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class, 'route_id', 'route_id')->orderBy('sequence_no');
    }

    public function scopeOnDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('route_date', $date);
    }
}
