<?php
namespace App\Http\Controllers;

use App\Exceptions\ExitException;
use App\Models\Gate;
use App\Models\ParkingSession;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\ZoneRow;
use App\Services\ExitService;
use Illuminate\Http\Request;

class ExitController extends Controller
{
    // S14/S15: layar Keluar
    public function show(Request $request, ParkingSession $session, ExitService $exit)
    {
        $this->milikSendiri($request, $session);
        $session->load(['vehicle', 'zone', 'row', 'tariff']);
        $status = $session->status->value;

        if (in_array($status, ['active', 'awaiting_payment'], true)) {
            return redirect()->route('billing')->with('status', 'Selesaikan pembayaran dulu untuk mendapatkan QR keluar.');
        }
        abort_if($status === 'void', 404);

        // Pembayaran sukses terakhir (menentukan varian S14 QRIS / S15 Tunai)
        $payment = Payment::whereHas('invoice', fn ($q) => $q->where('session_id', $session->id))
            ->where('status', 'success')->latest('paid_at')->latest('id')->first();

        $window = (int) Setting::get('exit_window_minutes', 15);
        $expired = $status === 'paid' && now()->greaterThan($session->exit_deadline_at);
        $token = null;
        $remaining = 0;

        if ($status === 'paid' && ! $expired) {
            $token = $exit->token($session);

            $hash = hash('sha256', $token);
            if ($session->exit_token_hash !== $hash) {
                $session->update(['exit_token_hash' => $hash]);
            }

            $remaining = max(0, (int) now()->diffInSeconds($session->exit_deadline_at, false));
        }

        // EXIT-05: prakiraan sampai QR dipindai
        $zoneFree = (int) ZoneRow::where('zone_id', $session->zone_id)->where('is_active', true)->selectRaw('SUM(capacity - occupied) as f')->value('f');
        $inside = (int) ZoneRow::where('is_active', true)->sum('occupied');

        return view('pages.exit', [
            'session' => $session,
            'payment' => $payment,
            'token' => $token,
            'expired' => $expired,
            'remaining' => $remaining,
            'total' => max(1, $window * 60),
            'forecast' => ['free' => $zoneFree, 'inside' => $inside],
            'endTime' => $session->exited_at ?? $session->paid_at ?? now(),
        ]);
    }

    // Polling: berpindah ke Beranda begitu QR dipindai di gerbang
    public function status(Request $request, ParkingSession $session)
    {
        $this->milikSendiri($request, $session);

        if ($session->status->value === 'exited') {
            session()->flash('status', 'Keluar parkir berhasil. Terima kasih, hati-hati di jalan!');

            return response()->json(['status' => 'success', 'redirect' => route('beranda')]);
        }

        return response()->json(['status' => 'pending', 'server_now' => now()->toIso8601String()]);
    }

    // EXIT-08: perbarui QR keluar
    public function renew(Request $request, ParkingSession $session, ExitService $exit)
    {
        $this->milikSendiri($request, $session);

        try {
            $result = $exit->renew($session);
        } catch (ExitException $e) {
            return redirect()->route('exit.show', $session)->with('status', $e->getMessage());
        }

        if ($result['invoice']) {
            return redirect()->route('pay.show', $result['invoice'])
                ->with('status', 'Melewati batas waktu keluar. Selesaikan tarif tambahan untuk mengaktifkan QR baru.');
        }

        return redirect()->route('exit.show', $session)->with('status', 'QR keluar diperbarui tanpa biaya tambahan.');
    }

    // Khusus lokal: simulasi scan QR di gerbang keluar
    public function simulateScan(Request $request, ParkingSession $session, ExitService $exit)
    {
        abort_unless(app()->isLocal(), 404);
        $this->milikSendiri($request, $session);

        $gate = Gate::where('type', 'exit')->where('is_active', true)->orderBy('id')->first();

        try {
            $exit->exit($exit->token($session), $gate);
        } catch (ExitException $e) {
            return back()->with('status', 'Ditolak gerbang: ' . $e->getMessage());
        }

        return back()->with('status', 'Scan di gerbang keluar disimulasikan.');
    }

    private function milikSendiri(Request $request, ParkingSession $session): void
    {
        abort_unless($session->user_id === $request->user()->id, 404);
    }
}