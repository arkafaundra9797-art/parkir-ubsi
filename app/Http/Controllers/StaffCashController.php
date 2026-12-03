<?php
namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\InvoiceService;
use App\Services\PaymentSettlement;
use App\Support\Audit;
use Illuminate\Http\Request;

class StaffCashController extends Controller
{
    // Cari kode 6 digit + antrean tunai (STAFF-03, STAFF-04)
    public function index(Request $request, InvoiceService $invoices)
    {
        $invoices->expireStale();

        $code = preg_replace('/\D/', '', (string) $request->query('code'));
        $payment = null;
        $notFound = false;

        if ($code !== '') {
            $payment = Payment::with('invoice.session.zone')
                ->where('method', 'cash')
                ->where('status', 'pending')
                ->where('cash_code', $code)
                ->first();
            $notFound = ! $payment;
        }

        $queue = Payment::with('invoice.session')
            ->where('method', 'cash')
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->oldest('id')
            ->get();

        return view('pages.staff-cash', compact('code', 'payment', 'notFound', 'queue'));
    }

    public function confirm(Request $request, Payment $payment, PaymentSettlement $settlement)
    {
        abort_unless($payment->method->value === 'cash', 404);

        $ok = $settlement->markPaid($payment, ['source' => 'staff'], $request->user()->id);

        if ($ok) {
            Audit::log('cash_confirm', 'payment', $payment->id, ['status' => 'pending'], [
                'status' => 'success', 'trx_no' => $payment->trx_no, 'amount' => (int) $payment->amount,
            ]);
        }

        return redirect()->route('staff.cash')->with(
            'status',
            $ok ? "Pembayaran tunai {$payment->trx_no} dikonfirmasi." : 'Sudah dikonfirmasi atau tagihan sudah tidak berlaku.'
        );
    }
}