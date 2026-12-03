<?php
namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\ZoneRow;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        ZoneRow::where('code', 'D1')->update(['occupied' => 14]);
        ZoneRow::where('code', 'like', 'M%')->update(['occupied' => 15]);

        Announcement::create([
            'title' => 'Perbaikan paving area samping lobi',
            'body' => '26–28 Okt · harap berhati-hati saat melintas',
            'level' => 'warning',
            'starts_at' => now()->subDay(),
        ]);
        Announcement::create([
            'title' => 'Jam padat keluar 16.00–17.00',
            'body' => 'Siapkan QR keluar lebih awal agar tidak antre',
            'level' => 'info',
            'starts_at' => now()->subDay(),
        ]);
    }
}