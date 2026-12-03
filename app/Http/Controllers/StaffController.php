<?php
namespace App\Http\Controllers;

use App\Models\ParkingSession;
use App\Models\Payment;
use App\Models\Vehicle;
use App\Models\VehicleChangeRequest;
use App\Models\ZoneRow;

class StaffController extends Controller
{
    // Ringkasan Panel Petugas
    public function home()
    {
        return view('pages.staff-home', [
            'masuk' => ParkingSession::where('entry_date', today()->toDateString())->count(),
            'keluar' => ParkingSession::whereDate('exited_at', today())->count(),
            'inside' => (int) ZoneRow::where('is_active', true)->sum('occupied'),
            'capacity' => (int) ZoneRow::where('is_active', true)->sum('capacity'),
            'cashPending' => Payment::where('method', 'cash')->where('status', 'pending')->where('expires_at', '>', now())->count(),
            'verifyPending' => Vehicle::where('verification_status', 'pending')->count()
                + VehicleChangeRequest::where('status', 'pending')->count(),
        ]);
    }
}