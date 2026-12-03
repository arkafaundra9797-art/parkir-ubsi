<?php
namespace App\Support;

class Fmt
{
    public static function rupiah(int|float $n): string
    {
        return 'Rp ' . number_format($n, 0, ',', '.');
    }

    public static function jam(?string $time): string
    {
        return $time ? str_replace(':', '.', substr($time, 0, 5)) : '-';
    }

    // 135 -> "2 j 15 m", 45 -> "45 m", 180 -> "3 j"
    public static function duration(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        if ($h === 0) {
            return $m . ' m';
        }

        return $m === 0 ? $h . ' j' : $h . ' j ' . $m . ' m';
    }

    // 38000 -> "38rb", 1500000 -> "1,5jt"
    public static function compact(int $rupiah): string
    {
        if ($rupiah >= 1_000_000) {
            return rtrim(rtrim(number_format($rupiah / 1_000_000, 1, ',', '.'), '0'), ',') . 'jt';
        }
        if ($rupiah >= 1_000) {
            return number_format(round($rupiah / 1_000), 0, ',', '.') . 'rb';
        }

        return (string) $rupiah;
    }

    // 2.5 -> "2,5 j"
    public static function hours(float $hours): string
    {
        return rtrim(rtrim(number_format($hours, 1, ',', '.'), '0'), ',') . ' j';
    }

    // 081234567890 -> "0812-3456-7890"
    public static function phone(string $number): string
    {
        return preg_replace('/^(\d{4})(\d{4})(\d+)$/', '$1-$2-$3', $number);
    }
}