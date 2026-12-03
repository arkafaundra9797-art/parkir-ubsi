<?php
namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Invoice;
use App\Models\ParkingSession;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleChangeRequest;
use App\Services\AvailabilityService;

class AdminController extends Controller
{
    // ADMIN-01: dashboard
    public function home(AvailabilityService $availability)
    {
        $summary = $availability->summary(Role::Admin); // kartu utama = total lahan, lainnya = per zona

        // Pendapatan hari ini per metode
        $revenue = Invoice::where('status', 'paid')
            ->whereDate('paid_at', today())
            ->selectRaw('paid_method, COUNT(*) as n, SUM(amount) as total')
            ->groupBy('paid_method')
            ->get()
            ->keyBy('paid_method');

        // Grafik masuk/keluar per jam (05.00 sampai 22.00)
        $in = ParkingSession::where('entry_date', today()->toDateString())
            ->selectRaw('HOUR(entered_at) as h, COUNT(*) as n')->groupBy('h')->pluck('n', 'h');
        $out = ParkingSession::whereDate('exited_at', today())
            ->selectRaw('HOUR(exited_at) as h, COUNT(*) as n')->groupBy('h')->pluck('n', 'h');

        $chart = collect(range(5, 22))->map(fn ($h) => ['h' => $h, 'in' => (int) ($in[$h] ?? 0), 'out' => (int) ($out[$h] ?? 0)]);

        return view('pages.admin-dashboard', [
            'total' => $summary['main'],
            'zones' => $summary['others'],
            'activity' => $availability->activityToday(),
            'qris' => ['n' => (int) ($revenue['qris']->n ?? 0), 'total' => (int) ($revenue['qris']->total ?? 0)],
            'cash' => ['n' => (int) ($revenue['cash']->n ?? 0), 'total' => (int) ($revenue['cash']->total ?? 0)],
            'chart' => $chart,
            'chartMax' => max(1, $chart->max(fn ($c) => max($c['in'], $c['out']))),
            'todo' => [
                'accounts' => User::where('status', 'pending_approval')->count(),
                'vehicles' => Vehicle::where('verification_status', 'pending')->count()
                    + VehicleChangeRequest::where('status', 'pending')->count(),
                'review' => Payment::where('raw_payload', 'like', '%"review"%')
                    ->where('raw_payload', 'not like', '%review_resolved%')->count(),
            ],
        ]);
    }
}