<?php

namespace App\Enums;

enum ValidationStatus: string implements HasLabel
{
    case PENDING = 'PENDING';
    case PROCESSING = 'PROCESSING';
    case MATCHED = 'MATCHED';
    case NEEDS_REVIEW = 'NEEDS_REVIEW';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Belum diperiksa',
            self::PROCESSING => 'Diproses',
            self::MATCHED => 'Cocok',
            self::NEEDS_REVIEW => 'Perlu Ditinjau',
            self::APPROVED => 'Disetujui',
            self::REJECTED => 'Ditolak',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::PENDING, self::PROCESSING => 'info',
            self::MATCHED, self::APPROVED => 'success',
            self::NEEDS_REVIEW => 'warning',
            self::REJECTED => 'danger',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
