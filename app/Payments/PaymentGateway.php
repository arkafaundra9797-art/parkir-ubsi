<?php
namespace App\Payments;

use App\Models\Invoice;
use App\Models\Payment;

interface PaymentGateway
{
    public function name(): string;

    /** @return array{gateway:string,gateway_ref:string,qr_payload:string} */
    public function createQris(Payment $payment, Invoice $invoice): array;

    /** pending | success | failed | expired */
    public function checkStatus(Payment $payment): string;

    public function verifySignature(string $rawBody, string $signature): bool;
}