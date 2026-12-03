<?php
namespace App\Services;

use App\Enums\AvailabilityStatus;
use App\Models\Zone;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ParkingMapService
{
    public function zones(?int $myRowId = null): Collection
    {
        return Zone::where('is_active', true)
            ->orderBy('sort_order')
            ->with(['rows' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->get()
            ->map(function (Zone $zone) use ($myRowId) {
                $capacity = (int) $zone->rows->sum('capacity');
                $occupied = (int) $zone->rows->sum('occupied');
                $free = max(0, $capacity - $occupied);

                $rows = $zone->rows->map(function ($row) use ($myRowId) {
                    $cells = $this->cells((int) $row->capacity, (int) $row->occupied, (int) $row->sort_order);

                    // Posisi motor pengguna: kotak terisi pertama di barisnya
                    $mine = null;
                    if ($myRowId !== null && (int) $row->id === $myRowId) {
                        $found = array_search(true, $cells, true);
                        $mine = $found === false ? null : $found;
                    }

                    return [
                        'code' => $row->code,
                        'pair' => $row->pair_group ?? 'solo-' . $row->code,
                        'cells' => $cells,
                        'mine' => $mine,
                    ];
                });

                return [
                    'id' => $zone->id,
                    'code' => $zone->code,
                    'name' => $zone->name,
                    'short' => Str::of($zone->name)->replaceFirst('Blok ', '')->before(' (')->toString(),
                    'capacity' => $capacity,
                    'occupied' => $occupied,
                    'free' => $free,
                    'status' => AvailabilityStatus::fromCounts($free, $capacity),
                    'pct' => $capacity > 0 ? round($free / $capacity * 100, 1) : 0,
                    'groups' => $rows->groupBy('pair')->values(),
                ];
            });
    }

    // Daftar kotak: true = terisi. Tepat $occupied kotak bernilai true.
    private function cells(int $capacity, int $occupied, int $seed): array
    {
        if ($capacity <= 0) {
            return [];
        }

        $k = collect([7, 9, 11, 13, 17, 19, 23])
            ->first(fn ($k) => $this->gcd($k, $capacity) === 1, 1);

        return collect(range(0, $capacity - 1))
            ->map(fn ($i) => ((($i + $seed) * $k) % $capacity) < $occupied)
            ->all();
    }

    private function gcd(int $a, int $b): int
    {
        return $b === 0 ? $a : $this->gcd($b, $a % $b);
    }
}