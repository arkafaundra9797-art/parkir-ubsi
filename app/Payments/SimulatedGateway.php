<?php
namespace App\Payments;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;

class SimulatedGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'simulated';
    }

    public function createQris(Payment $payment, Invoice $invoice): array
    {
        return [
            'gateway' => 'simulated',
            'gateway_ref' => 'SIM-' . $payment->trx_no,
            'qr_payload' => 'UBSI-QRIS-SIM|' . $payment->trx_no . '|' . $invoice->amount,
        ];
    }

    public function checkStatus(Payment $payment): string
    {
        return Cache::get('sim-payment:' . $payment->gateway_ref, 'pending');
    }

    public function verifySignature(string $rawBody, string $signature): bool
    {
        return hash_equals($this->sign($rawBody), $signature);
    }

    public function sign(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, (string) config('payment.webhook_secret'));
    }

    // Khusus uji: gateway "sudah menerima uang" tetapi webhook belum terkirim
    public function markPaidRemotely(Payment $payment): void
    {
        Cache::put('sim-payment:' . $payment->gateway_ref, 'success', now()->addHour());
    }
}