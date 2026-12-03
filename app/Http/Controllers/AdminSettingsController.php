<?php
namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminSettingsController extends Controller
{
    private const DEFAULT_RULES = [
        'Wajib membawa STNK dan tiket digital.',
        'Parkir hanya di area yang ditandai.',
        'Zona Dosen khusus pemegang akses dosen.',
        'Tiket hilang? Hubungi petugas di gerbang.',
    ];

    private const LABELS = [
        'invoice_ttl_minutes' => 'Masa berlaku tagihan',
        'exit_window_minutes' => 'Batas waktu keluar',
        'availability_ok_pct' => 'Ambang status Longgar',
        'notif_retention_days' => 'Retensi notifikasi',
        'max_vehicles' => 'Batas kendaraan per akun',
    ];

    // ADMIN-12
    public function index()
    {
        return view('pages.admin-settings', ['v' => $this->values()]);
    }

    public function update(Request $request)
    {
        $rules = [
            'invoice_ttl_minutes' => ['required', 'integer', 'between:5,60'],
            'exit_window_minutes' => ['required', 'integer', 'between:5,60'],
            'availability_ok_pct' => ['required', 'integer', 'between:5,50'],
            'notif_retention_days' => ['required', 'integer', 'between:7,365'],
            'max_vehicles' => ['required', 'integer', 'between:1,10'],
            'allowed_email_domains' => ['required', 'string', 'max:500'],
            'operator_name' => ['required', 'string', 'max:160'],
            'parking_rules' => ['nullable', 'string', 'max:2000'],
        ];

        $messages = [
            'allowed_email_domains.required' => 'Isi minimal satu domain email kampus.',
            'operator_name.required' => 'Nama pengelola wajib diisi.',
        ];
        foreach (self::LABELS as $field => $label) {
            $messages["$field.required"] = "$label wajib diisi.";
            $messages["$field.integer"] = "$label harus berupa angka bulat.";
            $messages["$field.between"] = "$label harus antara :min dan :max.";
        }

        $data = $request->validate($rules, $messages);

        $domains = collect(preg_split('/[\s,;]+/', Str::lower($data['allowed_email_domains']), -1, PREG_SPLIT_NO_EMPTY))->unique()->values();
        foreach ($domains as $domain) {
            if (! preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/', $domain)) {
                return back()->withErrors(['allowed_email_domains' => "Domain tidak valid: {$domain}"])->withInput();
            }
        }

        $rulesList = collect(preg_split('/\R/', (string) ($data['parking_rules'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($r) => trim($r))->filter()->take(10)->values();

        $new = [
            'invoice_ttl_minutes' => (string) $data['invoice_ttl_minutes'],
            'exit_window_minutes' => (string) $data['exit_window_minutes'],
            'availability_ok_pct' => (string) $data['availability_ok_pct'],
            'notif_retention_days' => (string) $data['notif_retention_days'],
            'max_vehicles' => (string) $data['max_vehicles'],
            'allowed_email_domains' => json_encode($domains->all()),
            'operator_name' => trim($data['operator_name']),
            'tariff_final' => $request->boolean('tariff_final') ? '1' : '0',
        ];

        $before = Setting::whereIn('key', array_merge(array_keys($new), ['parking_rules']))->pluck('value', 'key')->all();

        foreach ($new as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        // Aturan kosong = kembali ke aturan bawaan
        if ($rulesList->isEmpty()) {
            Setting::where('key', 'parking_rules')->delete();
        } else {
            Setting::updateOrCreate(['key' => 'parking_rules'], ['value' => json_encode($rulesList->all())]);
        }

        Audit::log('settings_update', 'settings', null, $before, $new + ['parking_rules' => $rulesList->all()]);

        return back()->with('status', 'Pengaturan disimpan.');
    }

    private function values(): array
    {
        $domains = json_decode((string) Setting::get('allowed_email_domains', '["bsi.ac.id"]'), true) ?: ['bsi.ac.id'];
        $rules = json_decode((string) Setting::get('parking_rules'), true) ?: self::DEFAULT_RULES;

        return [
            'invoice_ttl_minutes' => (int) Setting::get('invoice_ttl_minutes', 15),
            'exit_window_minutes' => (int) Setting::get('exit_window_minutes', 15),
            'availability_ok_pct' => (int) Setting::get('availability_ok_pct', 20),
            'notif_retention_days' => (int) Setting::get('notif_retention_days', 30),
            'max_vehicles' => (int) Setting::get('max_vehicles', 3),
            'allowed_email_domains' => implode("\n", $domains),
            'operator_name' => (string) Setting::get('operator_name', 'Pengelola Parkir UBSI Slipi'),
            'tariff_final' => Setting::get('tariff_final') === '1',
            'parking_rules' => implode("\n", $rules),
        ];
    }
}