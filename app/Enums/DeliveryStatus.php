<?php

namespace App\Enums;

enum DeliveryStatus: string implements HasLabel
{
    case ASSIGNED = 'ASSIGNED';
    case DELIVERED = 'DELIVERED';
    case FAILED = 'FAILED';
    case RESCHEDULED = 'RESCHEDULED';

    public function label(): string
    {
        return match ($this) {
            self::ASSIGNED => 'Ditugaskan',
            self::DELIVERED => 'Terkirim',
            self::FAILED => 'Gagal',
            self::RESCHEDULED => 'Dijadwalkan Ulang',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::ASSIGNED => 'info',
            self::DELIVERED => 'success',
            self::FAILED => 'danger',
            self::RESCHEDULED => 'warning',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
