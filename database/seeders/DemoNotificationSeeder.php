<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoNotificationSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('notifications')->where('data', 'like', '%"demo":true%')->delete();

        // [hari lalu, jam, menit, kategori, jenis, judul, isi, belum dibaca]
        $items = [
            [0, 9, 43, 'pembayaran', 'payment_success', 'Pembayaran berhasil', 'Rp 4.000 via QRIS untuk B 4821 KXA. Tunjukkan QR keluar di gerbang.', true],
            [0, 9, 43, 'parkir', 'exit_reminder', 'Segera keluar gerbang', 'Batas keluar 09.58 WIB. Lewat dari itu, tarif tambahan berlaku.', true],
            [0, 9, 41, 'pembayaran', 'invoice_created', 'Tagihan parkir dibuat', 'Estimasi Rp 4.000 untuk durasi 2 j 15 m di Blok Mahasiswa.', false],
            [0, 7, 26, 'parkir', 'entry_success', 'Berhasil masuk parkir', 'Gerbang masuk · Blok Mahasiswa · B 4821 KXA.', false],
            [0, 6, 30, 'parkir', 'announcement', 'Pengumuman parkir', 'Perbaikan paving area samping lobi, 26–28 Okt. Harap berhati-hati.', true],
            [1, 17, 19, 'parkir', 'exit_success', 'Keluar parkir berhasil', 'Slot Anda sudah dibebaskan. Terima kasih telah parkir di UBSI Slipi.', false],
            [1, 17, 12, 'pembayaran', 'payment_success', 'Pembayaran berhasil', 'Rp 6.000 via QRIS · tarif maksimal harian.', false],
            [1, 10, 5, 'akun', 'vehicle_verified', 'Kendaraan ditambahkan', 'D 1234 ABC berhasil diverifikasi petugas gerbang.', false],
            [3, 14, 20, 'akun', 'password_changed', 'Kata sandi diperbarui', 'Kata sandi akun berhasil diubah di perangkat ini.', false],
        ];

        foreach (User::whereIn('role', ['mahasiswa', 'dosen', 'staff'])->get() as $user) {
            foreach ($items as [$daysAgo, $h, $m, $category, $type, $title, $body, $unread]) {
                $at = now()->startOfDay()->subDays($daysAgo)->setTime($h, $m);

                DB::table('notifications')->insert([
                    'user_id' => $user->id,
                    'category' => $category,
                    'type' => $type,
                    'title' => $title,
                    'body' => $body,
                    'data' => json_encode(['demo' => true]),
                    'read_at' => $unread ? null : $at,
                    'created_at' => $at,
                    'updated_at' => $at,
                ]);
            }
        }
    }
}