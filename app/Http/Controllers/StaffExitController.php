<?php
namespace App\Http\Controllers;

use App\Exceptions\ExitException;
use App\Models\Gate;
use App\Services\ExitService;
use App\Support\Fmt;
use Illuminate\Http\Request;

class StaffExitController extends Controller
{
    public function index()
    {
        return view('pages.staff-exit');
    }

    // POST /staff/exit/scan: validasi QR keluar dan buka gerbang (EXIT-04, STAFF-02)
    public function scan(Request $request, ExitService $exit)
    {
        $token = trim((string) $request->input('token'));

        if ($token === '') {
            return $this->fail($request, 'Isi QR keluar wajib diisi.', 'EMPTY');
        }

        $gate = Gate::where('type', 'exit')->where('is_active', true)->orderBy('id')->first();
        if (! $gate) {
            return $this->fail($request, 'Gerbang keluar belum dikonfigurasi.', 'NO_GATE');
        }

        try {
            $session = $exit->exit($token, $gate, $request->user()->id);
        } catch (ExitException $e) {
            return $this->fail($request, $e->getMessage(), $e->errorCode);
        }

        $minutes = (int) floor($session->entered_at->diffInSeconds($session->exited_at, true) / 60);

        return response()->json([
            'ok' => true,
            'plate' => $session->plate_snapshot,
            'duration' => Fmt::duration($minutes),
            'total' => Fmt::rupiah($session->amount_paid),
        ]);
    }

    private function fail(Request $request, string $message, string $code)
    {
        return response()->json(['ok' => false, 'message' => $message, 'code' => $code], 422);
    }
}