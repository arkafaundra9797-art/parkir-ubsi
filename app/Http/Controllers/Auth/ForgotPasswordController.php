<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\ResetPasswordMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    public function create()
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request)
    {
        $data = $request->validate(
            ['email' => ['required', 'email']],
            ['email.required' => 'Email wajib diisi.', 'email.email' => 'Format email tidak valid.']
        );

        $email = Str::lower(trim($data['email']));
        $this->kirimTautan($email);
        $request->session()->put('reset_email', $email);

        // Respons sama, baik email terdaftar maupun tidak (AUTH-09)
        return redirect()->route('password.sent');
    }

    public function sent(Request $request)
    {
        $email = $request->session()->get('reset_email');

        if (! $email) {
            return redirect()->route('password.request');
        }

        return view('auth.check-email', ['email' => $email]);
    }

    public function resend(Request $request)
    {
        $email = $request->session()->get('reset_email');

        if (! $email) {
            return redirect()->route('password.request');
        }

        $this->kirimTautan($email);

        return redirect()->route('password.sent')->with('status', 'Tautan reset dikirim ulang.');
    }

    private function kirimTautan(string $email): void
    {
        Password::sendResetLink(['email' => $email], function ($user, $token) {
            $url = route('password.reset', ['token' => $token, 'email' => $user->email]);

            Mail::to($user->email)->send(new ResetPasswordMail($user, $url));

            if (app()->isLocal()) {
                session()->flash('dev_link', $url);
            }
        });
    }
}