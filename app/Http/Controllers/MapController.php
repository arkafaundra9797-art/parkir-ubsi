<?php
namespace App\Http\Controllers;

use App\Models\ParkingSession;
use App\Services\ParkingMapService;
use Illuminate\Http\Request;

class MapController extends Controller
{
    public function index(Request $request, ParkingMapService $map)
    {
        // Sesi parkir aktif milik pengguna (untuk penanda "Motor Anda")
        $mySession = ParkingSession::with('row')
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['active', 'awaiting_payment', 'paid'])
            ->latest('entered_at')
            ->first();

        $zones = $map->zones($mySession ? (int) $mySession->row_id : null);

        // Filter zona: ?zona=DOSEN. Tanpa filter = Semua
        $selected = $zones->firstWhere('code', $request->query('zona'));
        $shown = $selected ? collect([$selected]) : $zones;

        $capacity = (int) $shown->sum('capacity');
        $free = (int) $shown->sum('free');

        return view('pages.map', [
            'zones' => $zones,
            'shown' => $shown,
            'selected' => $selected,
            'stats' => ['free' => $free, 'taken' => $capacity - $free, 'capacity' => $capacity],
            'cards' => $zones->sortByDesc('capacity')->values(), // zona terbesar dulu, seperti Figma
            'mySession' => $mySession,
            'total' => (int) $zones->sum('capacity'),
        ]);
    }
}