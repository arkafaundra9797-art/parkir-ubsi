<?php
namespace App\Services;

use App\Models\Invoice;
use App\Models\ParkingSession;
use App\Models\Payment;
use App\Models\Setting;
use App\Support\Fmt;
use App\Support\Prefs;
use Illuminate\Support\Facades\DB;

class PaymentSettlement
{
    /** @return bool true bila baru saja dilunasi; false bila sudah lunas atau ditandai tinjauan */
    public function markPaid(Payment $payment, array $raw = [], ?int $confirmedBy = null): bool
    {
        return DB::transaction(function () use ($payment, $raw, $confirmedBy) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            // Idempoten: konfirmasi ganda tidak mengubah apa pun
            if ($payment->status->value === 'success') {
                return false;
            }

            $invoice = Invoice::lockForUpdate()->findOrFail($payment->invoice_id);

            // PAY-13: terlambat atau ganda (invoice sudah tidak pending) → tandai "perlu tinjauan"
            if ($invoice->status->value !== 'pending' || $payment->status->value !== 'pending') {
                $payment->update(['raw_payload' => $raw + ['review' => 'invoice sudah ' . $invoice->status->value]]);

                return false;
            }

            $paidAt = now();

            $payment->update([
                'status' => 'success',
                'paid_at' => $paidAt,
                'confirmed_by' => $confirmedBy,
                'raw_payload' => $raw ?: null,
            ]);
            $invoice->update(['status' => 'paid', 'paid_at' => $paidAt, 'paid_method' => $payment->method->value]);

            // Percobaan bayar lain pada invoice ini dibatalkan
            Payment::where('invoice_id', $invoice->id)
                ->where('id', '!=', $payment->id)
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            $session = ParkingSession::lockForUpdate()->findOrFail($invoice->session_id);
            $window = (int) Setting::get('exit_window_minutes', 15); // BR-11

            $session->update([
                'status' => 'paid',
                'paid_at' => $paidAt,
                'exit_deadline_at' => $paidAt->copy()->addMinutes($window),
                'amount_paid' => $session->amount_paid + $invoice->amount,
            ]);

            $now = now();
            $method = $payment->method->value === 'qris' ? 'QRIS' : 'Tunai';

            DB::table('notifications')->insert([
                'user_id' => $session->user_id,
                'category' => 'pembayaran',
                'type' => 'payment_success',
                'title' => 'Pembayaran berhasil',
                'body' => Fmt::rupiah($invoice->amount) . ' via ' . $method . ' untuk ' . $session->plate_snapshot . '. Tunjukkan QR keluar di gerbang.',
                'data' => json_encode(['invoice' => $invoice->ulid]),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // NOTIF-08: pengingat batas keluar saat lunas (mengikuti preferensi pengguna)
            if (Prefs::enabled($session->user_id, 'exit_reminder')) {
                DB::table('notifications')->insert([
                    'user_id' => $session->user_id,
                    'category' => 'parkir',
                    'type' => 'exit_reminder',
                    'title' => 'Segera keluar gerbang',
                    'body' => 'Batas keluar ' . $session->exit_deadline_at->format('H.i') . ' WIB. Lewat dari itu, tarif tambahan berlaku.',
                    'data' => json_encode(['session' => $session->ulid, 'stage' => 'paid']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            return true;
        });
    }
}