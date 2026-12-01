<?php

namespace App\Enums;

enum OrderType: string implements HasLabel
{
    case DIRECT = 'DIRECT';
    case DELIVERY = 'DELIVERY';

    public function label(): string
    {
        return match ($this) {
            self::DIRECT => 'Ambil Langsung',
            self::DELIVERY => 'Antar / Delivery',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
