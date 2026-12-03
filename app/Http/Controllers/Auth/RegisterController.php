<?php
namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Mail\VerifyEmailMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request)
    {
        $data = $request->validated();

        $user = User::create([
            'role' => $data['role'],
            'name' => $data['name'],
            'identity_number' => $data['identity_number'],
            'email' => $data['email'],
            'password' => $data['password'],
            // Mahasiswa langsung aktif; dosen/staff menunggu persetujuan admin
            'status' => $data['role'] === Role::Mahasiswa->value
                ? UserStatus::Active
                : UserStatus::PendingApproval,
        ]);

        $url = URL::temporarySignedRoute('verification.verify', now()->addHours(24), [
            'ulid' => $user->ulid,
            'hash' => sha1($user->email),
        ]);

        Mail::to($user->email)->send(new VerifyEmailMail($user, $url));

        return redirect()->route('login')
            ->with('status', 'Pendaftaran berhasil. Kami mengirim tautan verifikasi ke email Anda.')
            ->with('dev_link', app()->isLocal() ? $url : null);
    }
}