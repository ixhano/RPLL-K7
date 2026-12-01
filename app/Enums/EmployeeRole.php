<?php

namespace App\Enums;

enum EmployeeRole: string implements HasLabel
{
    case ADMIN = 'ADMIN';
    case DRIVER = 'DRIVER';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Admin',
            self::DRIVER => 'Driver',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
