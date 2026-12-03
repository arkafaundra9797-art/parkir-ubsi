<?php
namespace App\Services;

use App\Support\Fmt;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OperatingHoursService
{
    private const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    // Hari berurutan dengan jam sama digabung, mis. "Senin – Jumat"
    public function weekly(?Carbon $now = null): array
    {
        $today = ($now ?? now())->dayOfWeekIso;
        $groups = [];

        foreach (DB::table('operating_hours')->orderBy('day_of_week')->get() as $r) {
            $sig = $r->is_closed ? 'closed' : $r->open_time . '-' . $r->close_time;
            $last = array_key_last($groups);

            if ($last !== null && $groups[$last]['sig'] === $sig) {
                $groups[$last]['to'] = $r->day_of_week;
            } else {
                $groups[] = [
                    'sig' => $sig, 'from' => $r->day_of_week, 'to' => $r->day_of_week,
                    'closed' => (bool) $r->is_closed, 'open' => $r->open_time, 'close' => $r->close_time,
                ];
            }
        }

        return array_map(function ($g) use ($today) {
            $label = $g['from'] === $g['to']
                ? self::DAYS[$g['from']]
                : self::DAYS[$g['from']] . ' – ' . self::DAYS[$g['to']];

            return [
                'label' => $g['closed'] ? $label . ' & hari libur' : $label,
                'time' => $g['closed'] ? 'Tutup' : Fmt::jam($g['open']) . ' – ' . Fmt::jam($g['close']),
                'closed' => $g['closed'],
                'today' => $g['from'] <= $today && $today <= $g['to'],
            ];
        }, $groups);
    }

    // Gerbang buka atau tutup sekarang (mengikuti jam dan hari libur)
    public function gateOpen(?Carbon $now = null): bool
    {
        $now ??= now();
        $holiday = DB::table('holidays')->where('date', $now->toDateString())->first();

        if ($holiday) {
            if ($holiday->is_closed) {
                return false;
            }
            [$open, $close] = [$holiday->open_time, $holiday->close_time];
        } else {
            $row = DB::table('operating_hours')->where('day_of_week', $now->dayOfWeekIso)->first();
            if (! $row || $row->is_closed) {
                return false;
            }
            [$open, $close] = [$row->open_time, $row->close_time];
        }

        $t = $now->format('H:i:s');

        return $open && $close && $t >= $open && $t < $close;
    }
}