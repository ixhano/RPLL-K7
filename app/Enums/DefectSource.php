<?php

namespace App\Enums;

enum DefectSource: string implements HasLabel
{
    case INTERNAL = 'INTERNAL';
    case CUSTOMER_REPORT = 'CUSTOMER_REPORT';
    case RETURN_FINDING = 'RETURN_FINDING';

    public function label(): string
    {
        return match ($this) {
            self::INTERNAL => 'Kerusakan Internal',
            self::CUSTOMER_REPORT => 'Laporan Pelanggan',
            self::RETURN_FINDING => 'Temuan Saat Pengembalian',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
