<?php

use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    /**
     * Format angka menjadi Rupiah. Contoh: 43000 -> "Rp 43.000".
     */
    function rupiah(float|int|string|null $value, bool $withPrefix = true): string
    {
        $number = (float) ($value ?? 0);
        $formatted = number_format($number, 0, ',', '.');

        return $withPrefix ? 'Rp '.$formatted : $formatted;
    }
}

if (! function_exists('rupiah_precise')) {
    /**
     * Format Rupiah dengan dua angka desimal bila ada pecahan.
     */
    function rupiah_precise(float|int|string|null $value): string
    {
        $number = (float) ($value ?? 0);

        if (fmod($number, 1.0) === 0.0) {
            return 'Rp '.number_format($number, 0, ',', '.');
        }

        return 'Rp '.number_format($number, 2, ',', '.');
    }
}

if (! function_exists('tanggal_id')) {
    /**
     * Format tanggal Indonesia. Contoh: "12 Mei 2026".
     */
    function tanggal_id(DateTimeInterface|string|null $date, bool $withTime = false): string
    {
        if (blank($date)) {
            return '-';
        }

        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $carbon = $date instanceof DateTimeInterface
            ? Carbon::instance($date)
            : Carbon::parse($date);

        $carbon = $carbon->copy()->setTimezone(config('app.timezone'));

        $text = $carbon->day.' '.$bulan[(int) $carbon->month].' '.$carbon->year;

        if ($withTime) {
            $text .= ', '.$carbon->format('H:i').' WIB';
        }

        return $text;
    }
}

if (! function_exists('angka')) {
    /**
     * Format angka ribuan tanpa desimal.
     */
    function angka(float|int|string|null $value): string
    {
        return number_format((float) ($value ?? 0), 0, ',', '.');
    }
}
