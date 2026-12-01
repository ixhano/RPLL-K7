<?php

namespace App\Enums;

enum UploadStatus: string implements HasLabel
{
    case PENDING_UPLOAD = 'PENDING_UPLOAD';
    case UPLOADED = 'UPLOADED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_UPLOAD => 'Menunggu Unggah',
            self::UPLOADED => 'Terunggah',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::PENDING_UPLOAD => 'warning',
            self::UPLOADED => 'success',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
