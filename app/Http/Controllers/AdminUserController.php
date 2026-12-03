<?php
namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    // ADMIN-02: cari, filter, kelola
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $role = in_array($request->query('role'), array_map(fn ($c) => $c->value, Role::cases()), true) ? $request->query('role') : null;
        $status = in_array($request->query('status'), array_map(fn ($c) => $c->value, UserStatus::cases()), true) ? $request->query('status') : null;

        $users = User::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
                ->orWhere('identity_number', 'like', "%{$q}%")))
            ->when($role, fn ($query) => $query->where('role', $role))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByRaw("status = 'pending_approval' desc") // yang menunggu persetujuan di atas
            ->latest('id')
            ->simplePaginate(15)
            ->withQueryString();

        return view('pages.admin-users', [
            'users' => $users,
            'q' => $q,
            'role' => $role,
            'status' => $status,
            'roles' => Role::cases(),
            'statuses' => UserStatus::cases(),
        ]);
    }

    public function approve(User $user)
    {
        abort_unless($user->status === UserStatus::PendingApproval, 409);

        $user->update(['status' => 'active']);
        $this->notify($user, 'account_approved', 'Akun disetujui', 'Akun ' . ucfirst($user->role->value) . ' Anda sudah aktif. Silakan masuk.');
        Audit::log('user_approve', 'user', $user->id, ['status' => 'pending_approval'], ['status' => 'active']);

        return back()->with('status', "Akun {$user->name} disetujui.");
    }

    public function reject(Request $request, User $user)
    {
        abort_unless($user->status === UserStatus::PendingApproval, 409);
        $reason = $this->reason($request);

        $user->update(['status' => 'suspended']);
        $this->notify($user, 'account_rejected', 'Pendaftaran ditolak', $reason);
        Audit::log('user_reject', 'user', $user->id, ['status' => 'pending_approval'], ['status' => 'suspended', 'reason' => $reason]);

        return back()->with('status', "Pendaftaran {$user->name} ditolak.");
    }

    public function suspend(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 403, 'Anda tidak dapat menangguhkan akun sendiri.');
        abort_unless($user->status === UserStatus::Active, 409);
        $reason = $this->reason($request);

        $user->update(['status' => 'suspended']);
        DB::table('sessions')->where('user_id', $user->id)->delete(); // putus semua sesi login
        $this->notify($user, 'account_suspended', 'Akun ditangguhkan', $reason);
        Audit::log('user_suspend', 'user', $user->id, ['status' => 'active'], ['status' => 'suspended', 'reason' => $reason]);

        return back()->with('status', "Akun {$user->name} ditangguhkan.");
    }

    public function activate(User $user)
    {
        abort_unless($user->status === UserStatus::Suspended, 409);

        $user->update(['status' => 'active']);
        Audit::log('user_activate', 'user', $user->id, ['status' => 'suspended'], ['status' => 'active']);

        return back()->with('status', "Akun {$user->name} diaktifkan kembali.");
    }

    public function resetTwoFactor(User $user)
    {
        DB::table('user_devices')->where('user_id', $user->id)->delete();
        $user->update(['two_factor_enabled' => true]);
        Audit::log('user_reset_2fa', 'user', $user->id);

        return back()->with('status', "Verifikasi dua langkah {$user->name} direset. Perangkat tepercaya dihapus.");
    }

    // ADMIN-14: buat akun petugas atau admin
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'role' => ['required', Rule::in(['petugas', 'admin'])],
            'identity_number' => ['required', 'string', 'max:32', Rule::unique('users', 'identity_number')->where('role', $request->input('role'))],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'role.in' => 'Peran harus petugas atau admin.',
            'identity_number.required' => 'ID pegawai wajib diisi.',
            'identity_number.unique' => 'ID ini sudah terdaftar.',
        ]);

        $password = Str::password(12);

        $user = User::create([
            'role' => $data['role'],
            'name' => trim($data['name']),
            'email' => Str::lower($data['email']),
            'identity_number' => trim($data['identity_number']),
            'password' => $password,
            'status' => 'active',
            'email_verified_at' => now(),
            'two_factor_enabled' => true,
        ]);

        Audit::log('user_create', 'user', $user->id, null, ['role' => $user->role->value, 'email' => $user->email]);

        return back()
            ->with('status', "Akun {$user->name} dibuat.")
            ->with('temp_password', ['email' => $user->email, 'password' => $password]);
    }

    private function reason(Request $request): string
    {
        return $request->validate(
            ['reason' => ['required', 'string', 'min:3', 'max:255']],
            ['reason.required' => 'Alasan wajib diisi.', 'reason.min' => 'Alasan minimal 3 karakter.']
        )['reason'];
    }

    private function notify(User $user, string $type, string $title, string $body): void
    {
        DB::table('notifications')->insert([
            'user_id' => $user->id,
            'category' => 'akun',
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}