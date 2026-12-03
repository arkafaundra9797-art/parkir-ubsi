<?php
namespace Database\Seeders;

use App\Models\Gate;
use App\Models\Setting;
use App\Models\Tariff;
use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        if (Zone::exists()) {
            $this->command?->warn('Data awal sudah ada. Seeder produksi tidak dijalankan ulang.');

            return;
        }

        // Zona dan baris
        $dosen = Zone::create(['code' => 'DOSEN', 'name' => 'Blok Dosen & Staff (VIP)', 'allowed_roles' => ['dosen', 'staff'], 'capacity' => 20, 'sort_order' => 1]);
        $mhs = Zone::create(['code' => 'MHS', 'name' => 'Blok Mahasiswa', 'allowed_roles' => ['mahasiswa'], 'capacity' => 180, 'sort_order' => 2]);

        $dosen->rows()->create(['code' => 'D1', 'capacity' => 20, 'sort_order' => 1]);
        foreach (range(1, 9) as $i) {
            $mhs->rows()->create(['code' => "M$i", 'capacity' => 20, 'pair_group' => (int) ceil($i / 2), 'sort_order' => $i]);
        }

        // Gerbang (kunci dan kode manual acak)
        foreach ([['IN1', 'Masuk Jalur 1', 'entry'], ['OUT1', 'Keluar Jalur 1', 'exit']] as [$code, $name, $type]) {
            Gate::create([
                'code' => $code, 'name' => $name, 'type' => $type,
                'qr_secret' => Str::random(64),
                'manual_code' => sprintf('%06d', random_int(0, 999999)),
            ]);
        }

        // Tarif awal (ubah lewat Panel Admin → Tarif)
        Tariff::create([
            'vehicle_type' => 'motor', 'first_hour_fee' => 2000, 'next_hour_fee' => 1000,
            'daily_max' => 6000, 'free_minutes' => 0, 'effective_from' => today(), 'created_at' => now(),
        ]);

        // Jam operasional awal (ubah lewat Panel Admin → Jam Operasional)
        foreach (range(1, 7) as $day) {
            DB::table('operating_hours')->insert([
                'day_of_week' => $day,
                'open_time' => $day <= 5 ? '06:00' : ($day === 6 ? '07:00' : null),
                'close_time' => $day <= 5 ? '21:00' : ($day === 6 ? '17:00' : null),
                'is_closed' => $day === 7,
            ]);
        }

        // Pengaturan sistem awal (ubah lewat Panel Admin → Pengaturan)
        foreach ([
            'invoice_ttl_minutes' => '15', 'exit_window_minutes' => '15', 'availability_ok_pct' => '20',
            'notif_retention_days' => '30', 'allowed_email_domains' => '["bsi.ac.id"]',
            'max_vehicles' => '3', 'tariff_final' => '0',
        ] as $key => $value) {
            Setting::create(['key' => $key, 'value' => $value]);
        }
    }
}