<?php
namespace App\Payments;

use RuntimeException;

class GatewayManager
{
    public function driver(): PaymentGateway
    {
        $driver = config('payment.driver', 'simulated');

        // Gateway simulasi tidak boleh dipakai di produksi (webhook bisa dipalsukan)
        if ($driver === 'simulated' && app()->isProduction()) {
            throw new RuntimeException('Gateway simulasi dinonaktifkan di produksi. Atur PAYMENT_GATEWAY ke gateway QRIS asli.');
        }

        return match ($driver) {
            'simulated' => new SimulatedGateway(),
            // 'midtrans' => new MidtransGateway(), ... ditambahkan saat gateway dipilih (KT-02)
            default => throw new RuntimeException("Gateway pembayaran belum dikonfigurasi: {$driver}"),
        };
    }

    // QRIS tersedia hanya bila ada gateway yang sah (bukan simulasi di produksi)
    public function available(): bool
    {
        return ! (config('payment.driver', 'simulated') === 'simulated' && app()->isProduction());
    }
}