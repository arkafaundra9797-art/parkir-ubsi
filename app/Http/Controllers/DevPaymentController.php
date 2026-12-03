<?php
namespace App\Http\Controllers;

use App\Models\Payment;
use App\Payments\SimulatedGateway;
use App\Services\WebhookProcessor;
use Illuminate\Http\Request;

class DevPaymentController extends Controller
{
    public function simulate(Request $request, Payment $payment, WebhookProcessor $processor)
    {
        $payment->load('invoice');
        abort_unless(app()->isLocal() && $payment->invoice->user_id === $request->user()->id, 404);

        $gateway = new SimulatedGateway();

        // Mode "silent": uang diterima gateway tetapi webhook hilang (uji tombol Cek Status)
        if ($request->input('mode') === 'silent') {
            $gateway->markPaidRemotely($payment);

            return back()->with('status', 'Pembayaran disimulasikan tanpa webhook. Tekan "Cek Status Pembayaran".');
        }

        // Mode "webhook": kirim webhook bertanda tangan lewat jalur yang sama dengan gateway asli
        $body = json_encode([
            'order_id' => $payment->trx_no,
            'gateway_ref' => $payment->gateway_ref,
            'status' => 'success',
            'amount' => $payment->amount,
        ]);
        [$status, $message] = $processor->process($body, $gateway->sign($body));

        return back()->with('status', "Webhook simulasi diproses: {$status} {$message}");
    }
}