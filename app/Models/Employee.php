<?php

namespace App\Models;

use App\Enums\EmployeeRole;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    protected $table = 'employees';

    protected $primaryKey = 'employee_id';

    protected $fillable = [
        'employee_name',
        'role',
        'phone',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'role' => EmployeeRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'employee_id', 'employee_id');
    }

    public function routes(): HasMany
    {
        return $this->hasMany(DeliveryRoute::class, 'driver_employee_id', 'employee_id');
    }

    public function scopeDrivers(Builder $query): Builder
    {
        return $query->where('role', EmployeeRole::DRIVER)->where('is_active', true);
    }

    public function scopeAdmins(Builder $query): Builder
    {
        return $query->where('role', EmployeeRole::ADMIN)->where('is_active', true);
    }

    public function isAdmin(): bool
    {
        return $this->role === EmployeeRole::ADMIN;
    }

    public function isDriver(): bool
    {
        return $this->role === EmployeeRole::DRIVER;
    }
}
