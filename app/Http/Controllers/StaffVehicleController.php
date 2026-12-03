<?php
namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleChangeRequest;
use App\Support\Audit;
use App\Support\Plate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StaffVehicleController extends Controller
{
    // STAFF-05: antrean verifikasi
    public function index()
    {
        return view('pages.staff-vehicles', [
            'vehicles' => Vehicle::with('user')->where('verification_status', 'pending')->oldest('id')->get(),
            'requests' => VehicleChangeRequest::with('vehicle.user')->where('status', 'pending')->oldest('id')->get(),
        ]);
    }

    // Foto STNK tersimpan privat; hanya petugas yang bisa membukanya
    public function stnkVehicle(Vehicle $vehicle)
    {
        return $this->stnk($vehicle->stnk_photo_path);
    }

    public function stnkRequest(VehicleChangeRequest $changeRequest)
    {
        return $this->stnk($changeRequest->stnk_photo_path);
    }

    public function review(Request $request, Vehicle $vehicle)
    {
        [$decision, $reason] = $this->decision($request);
        $before = ['verification_status' => $vehicle->verification_status->value];

        if ($decision === 'approve') {
            $vehicle->update([
                'verification_status' => 'verified',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);
            $this->notify($vehicle->user_id, 'vehicle_verified', 'Kendaraan ditambahkan', $vehicle->plate_number . ' berhasil diverifikasi petugas gerbang.');
        } else {
            $vehicle->update([
                'verification_status' => 'rejected',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'rejection_reason' => $reason,
            ]);
            $this->notify($vehicle->user_id, 'vehicle_rejected', 'Kendaraan ditolak', $vehicle->plate_number . ': ' . $reason);
        }

        Audit::log('vehicle_' . $decision, 'vehicle', $vehicle->id, $before, [
            'verification_status' => $vehicle->verification_status->value, 'reason' => $reason,
        ]);

        return back()->with('status', $decision === 'approve' ? "{$vehicle->plate_number} disetujui." : "{$vehicle->plate_number} ditolak.");
    }

    public function reviewRequest(Request $request, VehicleChangeRequest $changeRequest)
    {
        [$decision, $reason] = $this->decision($request);
        $vehicle = $changeRequest->vehicle;
        $oldPlate = $vehicle->plate_number;

        if ($decision === 'approve') {
            $normalized = Plate::normalize($changeRequest->requested_plate);

            // Plat baru tidak boleh sudah dipakai kendaraan lain
            if (Vehicle::withTrashed()->where('plate_normalized', $normalized)->where('id', '!=', $vehicle->id)->exists()) {
                return back()->withErrors(['reason' => 'Plat baru sudah dipakai kendaraan lain. Tolak permintaan ini.']);
            }

            DB::transaction(function () use ($vehicle, $changeRequest, $normalized, $request) {
                $vehicle->update([
                    'plate_number' => Plate::format($normalized),
                    'plate_normalized' => $normalized,
                    'stnk_photo_path' => $changeRequest->stnk_photo_path ?? $vehicle->stnk_photo_path,
                    'verification_status' => 'verified',
                    'verified_by' => $request->user()->id,
                    'verified_at' => now(),
                ]);
                $changeRequest->update(['status' => 'approved', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
            });

            $this->notify($vehicle->user_id, 'vehicle_verified', 'Kendaraan ditambahkan', $oldPlate . ' diganti menjadi ' . $vehicle->plate_number . '.');
        } else {
            $changeRequest->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ]);
            $this->notify($vehicle->user_id, 'vehicle_rejected', 'Perubahan plat ditolak', $changeRequest->requested_plate . ': ' . $reason);
        }

        Audit::log('plate_change_' . $decision, 'vehicle', $vehicle->id,
            ['plate' => $oldPlate], ['requested' => $changeRequest->requested_plate, 'reason' => $reason]);

        return back()->with('status', $decision === 'approve' ? 'Perubahan plat disetujui.' : 'Perubahan plat ditolak.');
    }

    private function decision(Request $request): array
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:255'],
        ], ['reason.required_if' => 'Alasan penolakan wajib diisi.']);

        return [$data['decision'], $data['reason'] ?? null];
    }

    private function stnk(?string $path)
    {
        abort_unless($path && Storage::exists($path), 404);

        return Storage::response($path);
    }

    private function notify(int $userId, string $type, string $title, string $body): void
    {
        DB::table('notifications')->insert([
            'user_id' => $userId,
            'category' => 'akun',
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}