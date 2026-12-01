<?php

namespace App\Enums;

enum CompensationStatus: string implements HasLabel
{
    case NOT_APPLICABLE = 'NOT_APPLICABLE';
    case PENDING = 'PENDING';
    case PAID = 'PAID';

    public function label(): string
    {
        return match ($this) {
            self::NOT_APPLICABLE => 'Tidak Ada Kompensasi',
            self::PENDING => 'Menunggu Pembayaran',
            self::PAID => 'Sudah Dibayar',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::NOT_APPLICABLE => 'neutral',
            self::PENDING => 'warning',
            self::PAID => 'success',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
