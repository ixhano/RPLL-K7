<?php

namespace App\Enums;

interface HasLabel
{
    public function label(): string;

    /** @return array<string, string> */
    public static function options(): array;
}
