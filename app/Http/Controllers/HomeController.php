<?php
namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\Tariff;
use App\Services\AvailabilityService;
use App\Services\OperatingHoursService;
use App\Services\ParkingMapService;

class HomeController extends Controller
{
    public function index(AvailabilityService $availability, ParkingMapService $map, OperatingHoursService $hours)
    {
        $user = auth()->user();

        // Admin dan petugas bekerja dari panel masing-masing, bukan Beranda pengguna
        if ($user->role === Role::Admin) {
            return redirect()->route('admin.home');
        }
        if ($user->role === Role::Petugas) {
            return redirect()->route('staff.home');
        }

        return view('pages.beranda', [
            'user' => $user,
            'availability' => $availability->summary($user->role),
            'activity' => $availability->activityToday(),
            'announcements' => Announcement::active()->limit(3)->get(),
            'mapZones' => $map->zones(),
            'tariff' => Tariff::current()->first(),
            'hours' => $hours->weekly(),
            'gateOpen' => $hours->gateOpen(),
        ]);
    }
}