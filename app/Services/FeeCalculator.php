<?php
namespace App\Services;

use App\Models\Tariff;
use App\Support\Fmt;

class FeeCalculator
{
    /**
     * billed_hours = max(1, ceil((durasi - toleransi) / 60))
     * biaya = hari_penuh * maks_harian + min(maks_harian, jam_pertama + (sisa_jam - 1) * jam_berikutnya)
     */
    public function calculate(int $durationMinutes, Tariff $tariff): array
    {
        $billed = max(1, (int) ceil(($durationMinutes - (int) $tariff->free_minutes) / 60));
        $days = intdiv($billed, 24);
        $rest = $billed % 24;

        $first = (int) $tariff->first_hour_fee;
        $next = (int) $tariff->next_hour_fee;
        $max = (int) $tariff->daily_max;

        $restFee = $rest === 0 ? 0 : min($max, $first + ($rest - 1) * $next);

        return [
            'billed_hours' => $billed,
            'amount' => $days * $max + $restFee,
            'breakdown' => $this->breakdown($days, $rest, $first, $next, $max),
        ];
    }

    private function breakdown(int $days, int $rest, int $first, int $next, int $max): string
    {
        $parts = [];

        if ($days > 0) {
            $parts[] = $days . ' × ' . Fmt::rupiah($max) . ' (24 jam)';
        }

        if ($rest > 0) {
            $raw = $first + ($rest - 1) * $next;

            if ($raw > $max) {
                $parts[] = Fmt::rupiah($max) . ' (maksimal per hari)';
            } else {
                $text = $rest === 1
                    ? Fmt::rupiah($first)
                    : Fmt::rupiah($first) . ' + ' . ($rest - 1) . ' × ' . Fmt::rupiah($next);

                if ($raw === $max && $rest > 1) {
                    $text .= ' (mencapai maksimal)';
                }
                $parts[] = $text;
            }
        }

        return implode(' + ', $parts);
    }
}