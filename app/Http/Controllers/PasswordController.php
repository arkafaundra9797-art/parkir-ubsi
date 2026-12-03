<?php
namespace App\Http\Controllers;

use App\Mail\ResetPasswordMail;
use App\Rules\StrongPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordController extends Controller
{
    // S18: form reset kata sandi dari Profil
    public function edit(Request $request)
    {
        return view('pages.password', ['email' => $request->user()->email]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', new StrongPassword],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
        ]);

        $user = $request->user();

        $user->forceFill([
            'password' => $request->input('password'), // di-hash otomatis oleh cast
            'remember_token' => Str::random(60),
        ])->save();

        // AUTH-11: cabut sesi di perangkat lain, pertahankan sesi ini
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        DB::table('notifications')->insert([
            'user_id' => $user->id,
            'category' => 'akun',
            'type' => 'password_changed',
            'title' => 'Kata sandi diperbarui',
            'body' => 'Kata sandi akun berhasil diubah di perangkat ini.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('profile')->with('status', 'Kata sandi diperbarui. Perangkat lain otomatis keluar.');
    }

    // AUTH-12: "Lupa kata sandi saat ini?" kirim tautan reset ke email akun
    public function sendLink(Request $request)
    {
        $user = $request->user();

        Password::sendResetLink(['email' => $user->email], function ($u, $token) {
            $url = route('password.reset', ['token' => $token, 'email' => $u->email]);

            Mail::to($u->email)->send(new ResetPasswordMail($u, $url));

            if (app()->isLocal()) {
                session()->flash('dev_link', $url);
            }
        });

        return back()->with('status', 'Tautan reset dikirim ke ' . $user->email . '. Berlaku 30 menit.');
    }
}