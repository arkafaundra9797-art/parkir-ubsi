<?php
namespace App\Services;

use App\Enums\AvailabilityStatus;
use App\Enums\Role;
use App\Models\ParkingSession;
use App\Models\Zone;

class AvailabilityService
{
    public function summary(Role $role): array
    {
        $zones = Zone::where('is_active', true)
            ->orderBy('sort_order')
            ->with(['rows' => fn ($q) => $q->where('is_active', true)])
            ->get()
            ->map(fn (Zone $z) => $this->card($z->name, (int) $z->rows->sum('capacity'), (int) $z->rows->sum('occupied'), $z));

        $total = $this->card('Total Lahan', (int) $zones->sum('capacity'), (int) $zones->sum('occupied'));

        // Zona milik peran pengguna jadi kartu utama
        $main = $zones->first(fn ($c) => in_array($role->value, $c['zone']->allowed_roles ?? [], true));

        if ($main) {
            $others = $zones->reject(fn ($c) => $c['zone']->is($main['zone']))->push($total)->values();
        } else {
            // Petugas/admin: kartu utama = total lahan
            $main = $total;
            $others = $zones->values();
        }

        return ['main' => $main, 'others' => $others, 'total' => $total, 'updated_at' => now()];
    }

    public function activityToday(): array
    {
        $masuk = ParkingSession::where('entry_date', today()->toDateString())->count();
        $keluar = ParkingSession::whereDate('exited_at', today())->count();

        // HOME-06: Di dalam = Masuk - Keluar
        return ['masuk' => $masuk, 'keluar' => $keluar, 'dalam' => max(0, $masuk - $keluar)];
    }

    private function card(string $name, int $capacity, int $occupied, ?Zone $zone = null): array
    {
        $free = max(0, $capacity - $occupied);

        return [
            'zone' => $zone,
            'name' => $name,
            'capacity' => $capacity,
            'occupied' => $occupied,
            'free' => $free,
            'status' => AvailabilityStatus::fromCounts($free, $capacity),
            'pct' => $capacity > 0 ? round($free / $capacity * 100, 1) : 0,
        ];
    }
}