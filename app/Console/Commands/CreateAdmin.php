<?php
namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    protected $signature = 'parkir:create-admin {email} {name} {--identity=ADM001}';
    protected $description = 'Buat akun admin dengan kata sandi acak (dipakai saat go-live)';

    public function handle(): int
    {
        $email = Str::lower($this->argument('email'));
        $identity = (string) $this->option('identity');

        if (User::where('email', $email)->exists()) {
            $this->error('Email sudah terdaftar.');

            return self::FAILURE;
        }
        if (User::where('role', 'admin')->where('identity_number', $identity)->exists()) {
            $this->error("ID {$identity} sudah dipakai admin lain. Pakai --identity=ID_LAIN.");

            return self::FAILURE;
        }

        $password = Str::password(16);

        User::create([
            'role' => 'admin',
            'name' => $this->argument('name'),
            'email' => $email,
            'identity_number' => $identity,
            'password' => $password,
            'status' => 'active',
            'email_verified_at' => now(),
            'two_factor_enabled' => true,
        ]);

        $this->info('Admin dibuat.');
        $this->line("Email          : {$email}");
        $this->line("Kata sandi awal: {$password}");
        $this->warn('Simpan sekarang, lalu segera ganti lewat Profil → Reset Kata Sandi. Kata sandi ini tidak ditampilkan lagi.');

        return self::SUCCESS;
    }
}