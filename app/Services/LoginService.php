<?php
namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginService
{
    public function __construct(private DeviceService $devices) {}

    // Wajib untuk petugas dan admin; pengguna lain mengikuti pengaturan mereka (AUTH-13).
    // Di luar produksi, OTP bisa dimatikan lewat OTP_ENABLED=false. Di produksi saklar ini diabaikan.
    public static function requiresOtp(User $user): bool
    {
        if (! app()->isProduction() && ! config('parkir.otp_enabled')) {
            return false;
        }

        return in_array($user->role, [Role::Petugas, Role::Admin], true) || (bool) $user->two_factor_enabled;
    }

    public function finish(Request $request, User $user, bool $remember): void
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);
        $this->devices->register($user, $request, true);
    }
}