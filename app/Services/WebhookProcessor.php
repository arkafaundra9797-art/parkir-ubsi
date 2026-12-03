<?php
namespace App\Services;

use App\Models\Payment;
use App\Payments\GatewayManager;

class WebhookProcessor
{
    public function __construct(private GatewayManager $gateways, private PaymentSettlement $settlement) {}

    /** @return array{0:int,1:string} [kode HTTP, pesan] */
    public function process(string $rawBody, string $signature): array
    {
        if (! $this->gateways->driver()->verifySignature($rawBody, $signature)) {
            return [401, 'Tanda tangan tidak valid.'];
        }

        $data = json_decode($rawBody, true);
        $payment = is_array($data) ? Payment::where('trx_no', (string) ($data['order_id'] ?? ''))->first() : null;

        if (! $payment) {
            return [404, 'Transaksi tidak ditemukan.'];
        }

        // Nominal harus cocok dengan invoice; kalau tidak, tandai tinjauan dan jangan dilunasi
        if ((int) ($data['amount'] ?? -1) !== (int) $payment->amount) {
            $payment->update(['raw_payload' => $data + ['review' => 'nominal berbeda']]);

            return [200, 'Ditandai perlu tinjauan.'];
        }

        $status = $data['status'] ?? '';

        if ($status === 'success') {
            $this->settlement->markPaid($payment, $data);
        } elseif (in_array($status, ['failed', 'expired'], true) && $payment->status->value === 'pending') {
            $payment->update(['status' => $status, 'raw_payload' => $data]);
        }

        return [200, 'OK'];
    }
}