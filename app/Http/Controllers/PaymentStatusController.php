<?php
namespace App\Http\Controllers;

use App\Models\Payment;
use App\Payments\GatewayManager;
use App\Services\InvoiceService;
use App\Services\PaymentSettlement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class PaymentStatusController extends Controller
{
    // Polling klien (PAY-04)
    public function status(Request $request, Payment $payment, InvoiceService $invoices)
    {
        $this->milikSendiri($request, $payment);
        $invoices->expireStale($request->user());

        return $this->respond($payment->refresh());
    }

    // "Cek Status Pembayaran": paksa tanya ke gateway (PAY-05)
    public function check(Request $request, Payment $payment, GatewayManager $gateways, PaymentSettlement $settlement)
    {
        $this->milikSendiri($request, $payment);
        $payment->refresh();

        if ($payment->status->value === 'pending' && $payment->method->value === 'qris') {
            $result = $gateways->driver()->checkStatus($payment);

            if ($result === 'success') {
                $settlement->markPaid($payment, ['source' => 'check']);
            } elseif (in_array($result, ['failed', 'expired'], true)) {
                $payment->update(['status' => $result]);
            }
        }

        return $this->respond($payment->refresh());
    }

    private function respond(Payment $payment)
    {
        $payment->load('invoice.session');

        $data = [
            'status' => $payment->status->value,
            'server_now' => now()->toIso8601String(),
            'expires_at' => $payment->expires_at?->toIso8601String(),
        ];

        if ($payment->status->value === 'success') {
            session()->flash('status', 'Pembayaran berhasil. Status parkir Anda LUNAS.');
            // Layar Keluar (S14) dibuat di Part 9
            $data['redirect'] = Route::has('exit.show')
                ? route('exit.show', $payment->invoice->session)
                : route('billing');
        }

        return response()->json($data);
    }

    private function milikSendiri(Request $request, Payment $payment): void
    {
        $payment->load('invoice');
        abort_unless($payment->invoice->user_id === $request->user()->id, 404);
    }
}