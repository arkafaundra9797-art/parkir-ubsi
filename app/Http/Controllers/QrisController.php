<?php
namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Payments\GatewayManager;
use App\Services\InvoiceService;
use Illuminate\Http\Request;

class QrisController extends Controller
{
    // S12: layar bayar QRIS
    public function show(Request $request, Invoice $invoice, InvoiceService $invoices, GatewayManager $gateways)
    {
        abort_unless($invoice->user_id === $request->user()->id, 404);

        $invoices->expireStale($request->user());
        $invoice->refresh()->load('session.zone', 'session.tariff');

        if ($invoice->status->value !== 'pending') {
            return redirect()->route('pay.show', $invoice);
        }

        $payment = $invoice->payments()->where('status', 'pending')->where('method', 'qris')->latest('id')->first();
        if (! $payment) {
            return redirect()->route('pay.show', $invoice);
        }

        // Transaksi QRIS dibuat di gateway sekali per percobaan bayar
        if (! $payment->qr_payload) {
            $payment->update($gateways->driver()->createQris($payment, $invoice));
        }

        return view('pages.pay-qris', [
            'invoice' => $invoice,
            'payment' => $payment,
            // Sisa waktu dihitung server (tidak bergantung jam perangkat)
            'remaining' => max(0, (int) now()->diffInSeconds($invoice->expires_at, false)),
            'total' => max(1, (int) $invoice->issued_at->diffInSeconds($invoice->expires_at, true)),
        ]);
    }
}