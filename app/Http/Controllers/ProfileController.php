<?php
namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\ParkingSession;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    // S16: Profil & Pengaturan
    public function show(Request $request)
    {
        $user = $request->user();
        $vehicles = $user->vehicles()->orderByDesc('is_primary')->orderBy('id')->get();

        $month = ParkingSession::where('user_id', $user->id)
            ->where('entered_at', '>=', now()->startOfMonth())
            ->where('status', '!=', 'void')
            ->get(['amount_paid']);

        $prefs = DB::table('user_preferences')->where('user_id', $user->id)->first();
        $zone = Zone::where('is_active', true)->get()
            ->first(fn ($z) => in_array($user->role->value, $z->allowed_roles ?? [], true));

        return view('pages.profile', [
            'user' => $user,
            'vehicles' => $vehicles,
            'summary' => [
                'count' => $month->count(),
                'total' => (int) $month->sum('amount_paid'),
                'vehicles' => $vehicles->count(),
            ],
            'prefs' => [
                'exit_reminder' => $prefs ? (bool) $prefs->exit_reminder : true,
                'slot_alert' => $prefs ? (bool) $prefs->slot_alert : true,
                'announcement_notif' => $prefs ? (bool) $prefs->announcement_notif : true,
            ],
            'zoneName' => $zone ? (string) Str::of($zone->name)->replaceFirst('Blok ', '')->before(' (')->lower() : null,
            'window' => (int) Setting::get('exit_window_minutes', 15),
            'maxVehicles' => (int) Setting::get('max_vehicles', 3),
        ]);
    }

    // Ubah No. WhatsApp dan/atau Metode Bayar Utama (ACC-08)
    public function update(Request $request)
    {
        $user = $request->user();
        $data = [];

        if ($request->has('phone')) {
            $digits = preg_replace('/\D/', '', (string) $request->input('phone'));
            if (str_starts_with($digits, '62')) {
                $digits = '0' . substr($digits, 2);
            }
            $request->merge(['phone' => $digits]);

            $request->validate(
                ['phone' => ['nullable', 'regex:/^08\d{8,11}$/']],
                ['phone.regex' => 'Nomor WhatsApp tidak valid. Contoh: 0812-3456-7890.']
            );
            $data['phone'] = $digits ?: null;
        }

        if ($request->has('default_payment_method')) {
            $request->validate(['default_payment_method' => ['nullable', 'in:qris,cash']]);
            $data['default_payment_method'] = $request->input('default_payment_method') ?: null;
        }

        if ($data) {
            $user->update($data);
        }

        return redirect()->route('profile')->with('status', 'Perubahan disimpan.');
    }

    // Toggle preferensi, tersimpan otomatis (ACC-09)
    public function preferences(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'in:exit_reminder,slot_alert,announcement_notif,two_factor'],
            'value' => ['required', 'boolean'],
        ]);
        $user = $request->user();

        if ($data['key'] === 'two_factor') {
            // Wajib untuk petugas dan admin (BR-20)
            if (! $data['value'] && in_array($user->role, [Role::Petugas, Role::Admin], true)) {
                return response()->json(['message' => 'Verifikasi dua langkah wajib untuk petugas dan admin.'], 422);
            }
            $user->update(['two_factor_enabled' => $data['value']]);
        } else {
            DB::table('user_preferences')->updateOrInsert(
                ['user_id' => $user->id],
                [$data['key'] => $data['value'], 'updated_at' => now()]
            );
        }

        return response()->json(['ok' => true]);
    }

    // ACC-07: kendaraan utama
    public function primary(Request $request, Vehicle $vehicle)
    {
        abort_unless($vehicle->user_id === $request->user()->id, 404);

        DB::transaction(function () use ($vehicle, $request) {
            Vehicle::where('user_id', $request->user()->id)->update(['is_primary' => false]);
            $vehicle->update(['is_primary' => true]);
        });

        return back()->with('status', 'Kendaraan utama diperbarui.');
    }
}