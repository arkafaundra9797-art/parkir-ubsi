<?php
namespace App\Http\Controllers;

use App\Exceptions\EntryException;
use App\Models\Gate;
use App\Models\ParkingSession;
use App\Models\Setting;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\EntryService;
use App\Services\ExitService;
use App\Services\GateToken;
use Illuminate\Http\Request;

class EntryController extends Controller
{
    public function scan(Request $request, AvailabilityService $availability)
    {
        $user = $request->user();

        // Parkir berjalan yang belum lunas: tampilkan tiketnya (ENTRY-06).
        // Parkir yang sudah lunas tidak menghalangi: scan masuk berikutnya menyelesaikannya otomatis.
        $active = ParkingSession::where('user_id', $user->id)
            ->whereIn('status', ['active', 'awaiting_payment'])
            ->latest('entered_at')->first();

        if ($active) {
            return redirect()->route('tickets.show', $active)->with('status', 'Anda masih memiliki parkir aktif.');
        }

        return view('pages.scan', ['main' => $availability->summary($user->role)['main'], 'exitSession' => null]);
    }

    public function store(Request $request, EntryService $entry, ExitService $exit, GateToken $tokens)
    {
        $user = $request->user();

        try {
            [$gate, $method] = $this->resolveGate($request, $tokens);

            // QR atau kode gerbang keluar: keluar mandiri
            if ($gate->type === 'exit') {
                return $this->selfExit($user, $gate, $exit);
            }

            // Masuk lagi setelah membayar: sesi lunas sebelumnya diselesaikan lebih dulu
            $this->closePaidSession($user, $exit);

            $vehicle = null;
            if ($ulid = $request->input('vehicle_id')) {
                $vehicle = $user->vehicles()->where('ulid', $ulid)->first();
            }

            $session = $entry->enter($user, $gate, $method, $vehicle);
        } catch (EntryException $e) {
            if (isset($e->context['redirect'])) {
                session()->flash('status', $e->getMessage());
            }

            return response()->json(['code' => $e->errorCode, 'message' => $e->getMessage()] + $e->context, $e->status);
        }

        return response()->json(['redirect' => route('tickets.show', $session)], 201);
    }

    // Menyelesaikan sesi yang sudah lunas (kendaraan dianggap sudah keluar) sebelum sesi baru dibuat
    private function closePaidSession(User $user, ExitService $exit): void
    {
        $paid = ParkingSession::where('user_id', $user->id)->where('status', 'paid')->latest('paid_at')->first();

        if (! $paid) {
            return;
        }

        if ((string) Setting::get('self_exit_enabled', '1') === '0') {
            throw new EntryException('PAID_NOT_EXITED', 'Parkir sebelumnya belum keluar. Tunjukkan QR keluar ke petugas dulu.', 409);
        }

        $exitGate = Gate::where('type', 'exit')->where('is_active', true)->orderBy('id')->first();
        if (! $exitGate) {
            throw new EntryException('NO_EXIT_GATE', 'Gerbang keluar belum dikonfigurasi. Hubungi petugas.', 409);
        }

        try {
            $exit->exit($exit->token($paid), $exitGate, null);
        } catch (EntryException $e) {
            // Batas waktu keluar sudah lewat: perbarui QR keluar dulu (bisa ada tarif tambahan)
            if ($e->errorCode === 'EXIT_EXPIRED') {
                throw new EntryException('EXIT_EXPIRED', 'Batas waktu keluar terlewati. Perbarui QR keluar dulu sebelum masuk lagi.', 409, [
                    'redirect' => route('exit.show', $paid),
                ]);
            }

            throw $e;
        }
    }

    // Keluar mandiri lewat QR atau kode gerbang keluar
    private function selfExit(User $user, Gate $gate, ExitService $exit)
    {
        if ((string) Setting::get('self_exit_enabled', '1') === '0') {
            throw new EntryException('SELF_EXIT_OFF', 'Keluar mandiri dinonaktifkan. Tunjukkan QR keluar ke petugas.', 403);
        }

        $session = ParkingSession::where('user_id', $user->id)->where('status', 'paid')->latest('paid_at')->first();

        if (! $session) {
            $open = ParkingSession::where('user_id', $user->id)->whereIn('status', ['active', 'awaiting_payment'])->exists();

            throw new EntryException('NOT_PAID', $open
                ? 'Selesaikan pembayaran dulu sebelum keluar.'
                : 'Tidak ada parkir yang perlu dikeluarkan.', 409);
        }

        try {
            $exit->exit($exit->token($session), $gate, null);
        } catch (EntryException $e) {
            if ($e->errorCode === 'EXIT_EXPIRED') {
                session()->flash('status', 'Batas waktu keluar terlewati. Perbarui QR keluar.');

                return response()->json(['code' => $e->errorCode, 'message' => $e->getMessage(), 'redirect' => route('exit.show', $session)], $e->status);
            }

            throw $e;
        }

        session()->flash('status', 'Keluar parkir berhasil. Terima kasih, hati-hati di jalan!');

        return response()->json(['redirect' => route('beranda')]);
    }

    private function resolveGate(Request $request, GateToken $tokens): array
    {
        $gate = null;
        $method = 'qr';

        if ($token = trim((string) $request->input('qr_token'))) {
            $gate = $tokens->resolve($token);
        } elseif ($code = trim((string) $request->input('manual_code'))) {
            $method = 'manual_code';
            $gate = Gate::where('manual_code', $code)->where('is_active', true)->first();
        }

        if (! $gate) {
            throw new EntryException('QR_INVALID', 'QR tidak valid. Coba lagi atau masukkan kode manual.', 422);
        }

        return [$gate, $method];
    }
}