<?php
namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Models\Gate;
use App\Models\Setting;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Zona & baris
        $dosen = Zone::create(['code' => 'DOSEN', 'name' => 'Blok Dosen & Staff (VIP)', 'allowed_roles' => ['dosen', 'staff'], 'capacity' => 20, 'sort_order' => 1]);
        $mhs = Zone::create(['code' => 'MHS', 'name' => 'Blok Mahasiswa', 'allowed_roles' => ['mahasiswa'], 'capacity' => 180, 'sort_order' => 2]);

        $dosen->rows()->create(['code' => 'D1', 'capacity' => 20, 'sort_order' => 1]);
        foreach (range(1, 9) as $i) {
            $mhs->rows()->create(['code' => "M$i", 'capacity' => 20, 'pair_group' => (int) ceil($i / 2), 'sort_order' => $i]);
        }

        // Gerbang
        foreach ([['IN1', 'Masuk Jalur 1', 'entry'], ['OUT1', 'Keluar Jalur 1', 'exit']] as [$code, $name, $type]) {
            Gate::create([
                'code' => $code, 'name' => $name, 'type' => $type,
                'qr_secret' => Str::random(64),
                'manual_code' => sprintf('%06d', random_int(0, 999999)),
            ]);
        }

        // Tarif motor: 2000 / 1000 / 6000
        Tariff::create([
            'vehicle_type' => 'motor', 'first_hour_fee' => 2000, 'next_hour_fee' => 1000,
            'daily_max' => 6000, 'free_minutes' => 0, 'effective_from' => today(), 'created_at' => now(),
        ]);

        // Jam operasional: Sen-Jum 06-21, Sab 07-17, Min tutup
        foreach (range(1, 7) as $day) {
            DB::table('operating_hours')->insert([
                'day_of_week' => $day,
                'open_time' => $day <= 5 ? '06:00' : ($day === 6 ? '07:00' : null),
                'close_time' => $day <= 5 ? '21:00' : ($day === 6 ? '17:00' : null),
                'is_closed' => $day === 7,
            ]);
        }

        // Pengaturan sistem
        foreach ([
            'invoice_ttl_minutes' => '15', 'exit_window_minutes' => '15', 'availability_ok_pct' => '20',
            'notif_retention_days' => '30', 'allowed_email_domains' => '["bsi.ac.id"]',
            'max_vehicles' => '3', 'free_minutes' => '0',
        ] as $key => $value) {
            Setting::create(['key' => $key, 'value' => $value]);
        }

        // Akun contoh (khusus development, kata sandi: password)
        foreach ([
            ['admin', 'Admin Parkir', 'ADM001', 'admin@bsi.ac.id'],
            ['petugas', 'Petugas Parkir', 'PTG001', 'petugas@bsi.ac.id'],
            ['dosen', 'Dosen Contoh', '0412345678', 'dosen@bsi.ac.id'],
            ['mahasiswa', 'Mahasiswa Contoh', '12230001', 'mahasiswa@bsi.ac.id'],
        ] as [$role, $name, $identity, $email]) {
            User::create([
                'role' => $role, 'name' => $name, 'identity_number' => $identity, 'email' => $email,
                'password' => 'password', 'status' => UserStatus::Active, 'email_verified_at' => now(),
            ]);
        }
    }
}