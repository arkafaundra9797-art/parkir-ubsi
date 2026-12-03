<?php
namespace App\Http\Controllers;

use App\Exceptions\ExitException;
use App\Models\Gate;
use App\Models\ParkingSession;
use App\Models\Vehicle;
use App\Services\ExitService;
use App\Services\FeeCalculator;
use App\Support\Audit;
use App\Support\Fmt;
use App\Support\Plate;
use Illuminate\Http\Request;

class StaffPlateController extends Controller
{
    // STAFF-06: cari plat
    public function index(Request $request, FeeCalculator $calculator)
    {
        $q = Plate::normalize($request->query('q'));
        $items = collect();

        if (strlen($q) >= 2) {
            $items = Vehicle::with('user')
                ->where('plate_normalized', 'like', '%' . $q . '%')
                ->orderBy('plate_normalized')
                ->limit(10)
                ->get()
                ->map(function (Vehicle $v) use ($calculator) {
                    $sessions = ParkingSession::with(['zone', 'row', 'tariff'])
                        ->where('vehicle_id', $v->id)->latest('entered_at')->limit(6)->get();
                    $active = $sessions->first(fn ($s) => in_array($s->status->value, ['active', 'awaiting_payment', 'paid'], true));

                    $minutes = 0;
                    $due = 0;
                    if ($active) {
                        $minutes = (int) floor($active->entered_at->diffInSeconds(now(), true) / 60);
                        $fee = $calculator->calculate($minutes, $active->tariff)['amount'];
                        $needsPayment = in_array($active->status->value, ['active', 'awaiting_payment'], true)
                            || ($active->status->value === 'paid' && now()->greaterThan($active->exit_deadline_at));
                        $due = $needsPayment ? max(0, $fee - (int) $active->amount_paid) : 0;
                    }

                    return [
                        'vehicle' => $v,
                        'active' => $active,
                        'minutes' => $minutes,
                        'due' => $due,
                        'history' => $sessions->reject(fn ($s) => $active && $s->id === $active->id)->take(5),
                    ];
                });
        }

        return view('pages.staff-plate', [
            'q' => (string) $request->query('q'),
            'items' => $items,
            'searched' => strlen($q) >= 2,
        ]);
    }

    // EXIT-11: keluar manual
    public function manualExit(Request $request, ParkingSession $session, ExitService $exit)
    {
        $data = $this->reason($request);
        $gate = Gate::where('type', 'exit')->where('is_active', true)->orderBy('id')->first();

        if (! $gate) {
            return back()->withErrors(['reason' => 'Gerbang keluar belum dikonfigurasi.']);
        }

        try {
            $result = $exit->manualExit($session, $gate, $request->user()->id, $data['reason']);
        } catch (ExitException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        Audit::log('manual_exit', 'parking_session', $session->id, null, [
            'ticket' => $session->ticket_no, 'reason' => $data['reason'], 'cash_collected' => $result['collected'],
        ]);

        $note = $result['collected'] > 0 ? ' Tunai ' . Fmt::rupiah($result['collected']) . ' diterima.' : '';

        return back()->with('status', "Keluar manual diproses untuk {$session->plate_snapshot}." . $note);
    }

    // STAFF-07: batalkan sesi
    public function void(Request $request, ParkingSession $session, ExitService $exit)
    {
        $data = $this->reason($request);

        try {
            $exit->voidSession($session, $request->user()->id, $data['reason']);
        } catch (ExitException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        Audit::log('session_void', 'parking_session', $session->id, ['status' => 'active'], [
            'status' => 'void', 'ticket' => $session->ticket_no, 'reason' => $data['reason'],
        ]);

        return back()->with('status', "Sesi {$session->ticket_no} dibatalkan. Slot dibebaskan.");
    }

    private function reason(Request $request): array
    {
        return $request->validate(
            ['reason' => ['required', 'string', 'min:5', 'max:255']],
            ['reason.required' => 'Alasan wajib diisi.', 'reason.min' => 'Alasan minimal 5 karakter.']
        );
    }
}