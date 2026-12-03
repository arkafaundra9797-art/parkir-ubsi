<?php
namespace App\Enums;

use App\Models\Setting;

enum AvailabilityStatus: string
{
    case Longgar = 'longgar';
    case Terbatas = 'terbatas';
    case Penuh = 'penuh';

    // BR-06: Longgar bila sisa >= ambang% kapasitas (pengaturan), Penuh bila sisa 0
    public static function fromCounts(int $free, int $capacity): self
    {
        if ($free <= 0) {
            return self::Penuh;
        }

        return $free >= $capacity * self::threshold() ? self::Longgar : self::Terbatas;
    }

    private static function threshold(): float
    {
        static $cache = null;

        return $cache ??= ((int) Setting::get('availability_ok_pct', 20)) / 100;
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Longgar => '#3ddb99',
            self::Terbatas => '#FBBF24',
            self::Penuh => '#FF6B7A',
        };
    }
}