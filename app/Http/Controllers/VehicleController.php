<?php
namespace App\Http\Controllers;

use App\Http\Requests\VehicleRequest;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Models\VehicleChangeRequest;
use App\Support\Plate;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VehicleController extends Controller
{
    public function create()
    {
        return view('pages.vehicle-form', ['vehicle' => null]);
    }

    public function store(VehicleRequest $request)
    {
        $user = $request->user();
        $count = $user->vehicles()->count();
        $max = (int) Setting::get('max_vehicles', 3); // BR-16

        if ($count >= $max) {
            throw ValidationException::withMessages(['plate_number' => "Maksimal {$max} kendaraan per akun."]);
        }

        Vehicle::create([
            'user_id' => $user->id,
            'plate_number' => Plate::format($request->input('plate_normalized')),
            'plate_normalized' => $request->input('plate_normalized'),
            'vehicle_type' => 'motor',
            'is_primary' => $count === 0,
            'verification_status' => 'pending',
            'stnk_photo_path' => $this->simpanStnk($request),
        ]);

        return redirect()->route('beranda')->with('status', 'Kendaraan ditambahkan. Menunggu verifikasi petugas.');
    }

    public function edit(Request $request, Vehicle $vehicle)
    {
        $this->milikSendiri($request, $vehicle);

        return view('pages.vehicle-form', ['vehicle' => $vehicle]);
    }

    public function update(VehicleRequest $request, Vehicle $vehicle)
    {
        $this->milikSendiri($request, $vehicle);

        if ($vehicle->changeRequests()->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['plate_number' => 'Sudah ada permintaan perubahan yang menunggu verifikasi.']);
        }

        // Plat lama tetap berlaku sampai petugas menyetujui (ACC-06)
        VehicleChangeRequest::create([
            'vehicle_id' => $vehicle->id,
            'requested_plate' => Plate::format($request->input('plate_normalized')),
            'stnk_photo_path' => $this->simpanStnk($request),
            'status' => 'pending',
        ]);

        return redirect()->route('beranda')->with('status', 'Permintaan ubah plat dikirim. Diverifikasi petugas paling lama 1×24 jam.');
    }

    private function milikSendiri(Request $request, Vehicle $vehicle): void
    {
        abort_unless($vehicle->user_id === $request->user()->id, 404);
    }

    private function simpanStnk(Request $request): ?string
    {
        return $request->hasFile('stnk') ? $request->file('stnk')->store('stnk') : null; // disk privat
    }
}