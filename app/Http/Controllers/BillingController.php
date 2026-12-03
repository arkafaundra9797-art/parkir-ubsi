<?php
namespace App\Http\Controllers;

use App\Models\ParkingSession;
use App\Models\Tariff;
use App\Services\FeeCalculator;
use App\Services\InvoiceService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class BillingController extends Controller
{
    public function index(Request $request, InvoiceService $invoices, FeeCalculator $calculator)
    {
        $user = $request->user();
        $invoices->expireStale($user);

        // Sesi berjalan + estimasi (dihitung server)
        $active = ParkingSession::with(['tariff', 'zone', 'vehicle'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['active', 'awaiting_payment', 'paid'])
            ->latest('entered_at')->first();

        $estimate = null;
        $pending = null;
        if ($active) {
            $minutes = (int) floor($active->entered_at->diffInSeconds(now(), true) / 60);
            $estimate = $calculator->calculate($minutes, $active->tariff) + ['minutes' => $minutes];
            $pending = $active->invoices()->where('status', 'pending')->latest('id')->first();
        }

        // Ringkasan bulan berjalan
        $month = ParkingSession::where('user_id', $user->id)
            ->where('entered_at', '>=', now()->startOfMonth())
            ->where('status', '!=', 'void')
            ->get(['entered_at', 'exited_at', 'amount_paid']);
        $done = $month->whereNotNull('exited_at');

        $summary = [
            'count' => $month->count(),
            'total' => (int) $month->sum('amount_paid'),
            'avg_hours' => $done->isEmpty()
                ? 0
                : $done->avg(fn ($s) => $s->entered_at->diffInMinutes($s->exited_at, true)) / 60,
        ];

        // Riwayat dengan filter rentang dan "muat lebih banyak"
        $rentang = in_array($request->query('rentang'), ['7', '30'], true) ? (int) $request->query('rentang') : null;
        $limit = min(100, max(10, (int) $request->query('limit', 10)));

        $query = ParkingSession::with('invoices')
            ->where('user_id', $user->id)
            ->where('status', 'exited')
            ->latest('entered_at');
        if ($rentang) {
            $query->where('entered_at', '>=', now()->subDays($rentang)->startOfDay());
        }

        $total = (clone $query)->count();
        $history = $query->limit($limit)->get();

        return view('pages.billing', [
            'active' => $active,
            'estimate' => $estimate,
            'pending' => $pending,
            'summary' => $summary,
            'history' => $history,
            'hasMore' => $total > $limit,
            'rentang' => $rentang,
            'limit' => $limit,
            'tariff' => Tariff::current()->first(),
        ]);
    }

    public function invoice(Request $request, ParkingSession $session, InvoiceService $invoices)
    {
        abort_unless($session->user_id === $request->user()->id, 404);

        try {
            $invoice = $invoices->issue($session);
        } catch (DomainException $e) {
            return redirect()->route('billing')->with('status', $e->getMessage());
        }

        // Layar Metode Pembayaran (S11) dibuat di Part 7B
        if (Route::has('pay.show')) {
            return redirect()->route('pay.show', $invoice);
        }

        return redirect()->route('billing')->with('status', 'Tagihan ' . $invoice->invoice_no . ' dibuat. Nominal dikunci selama 15 menit.');
    }
}