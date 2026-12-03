<?php
namespace App\Http\Controllers\Auth;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;

class VerifyEmailController extends Controller
{
    public function __invoke(string $ulid, string $hash)
    {
        $user = User::where('ulid', $ulid)->firstOrFail();

        abort_unless(hash_equals(sha1($user->email), $hash), 403);

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $pesan = $user->status === UserStatus::PendingApproval
            ? 'Email terverifikasi. Akun Anda menunggu persetujuan admin.'
            : 'Email terverifikasi. Silakan masuk.';

        return redirect()->route('login')->with('status', $pesan);
    }
}