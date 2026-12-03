<?php
namespace App\Support;

class Plate
{
    // "b 7712-klm" -> "B7712KLM" (dipakai untuk cek keunikan)
    public static function normalize(?string $plate): string
    {
        return preg_replace('/[^A-Z0-9]/', '', mb_strtoupper((string) $plate));
    }

    // "B7712KLM" -> "B 7712 KLM"
    public static function format(string $normalized): string
    {
        if (preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})$/', $normalized, $m)) {
            return trim($m[1] . ' ' . $m[2] . ' ' . $m[3]);
        }

        return $normalized;
    }
}