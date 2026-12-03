<?php
namespace App\Services;

use App\Exceptions\ExitException;
use App\Models\Gate;
use App\Models\Invoice;
use App\Models\ParkingSession;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\ZoneRow;
use Illuminate\Support\Facades\DB;

class ExitService
{
    public function __construct(
        private FeeCalculator $calculator,
        private InvoiceService $invoices,
        private PaymentSettlement $settlement,
    ) {}

    /** QR keluar: terikat ke sesi dan batas waktu keluar; berubah otomatis saat QR diperbarui. */
    public function token(ParkingSession $session): string
    {
        $payload = $this->encode(json_encode(['s' => $session->ulid, 'd' => $session->exit_deadline_at->timestamp]));

        return $payload . '.' . $this->sign($payload);
    }

    /** Dipanggil saat QR dipindai di gerbang keluar. */
    public function exit(string $token, Gate $gate, ?int $staffId = null): ParkingSession
    {
        try {
            return DB::transaction(fn () => $this->process($token, $gate, $staffId));
        } catch (ExitException $e) {
            DB::table('gate_events')->insert([
                'session_id' => $e->context['session_id'] ?? null,
                'gate_id' => $gate->id,
                'user_id' => $staffId,
                'event' => 'exit',
                'result' => 'rejected',
                'meta' => json_encode(['code' => $e->errorCode]),
                'created_at' => now(),
            ]);

            throw $e;
        }
    }

    /**
     * Perbarui QR keluar setelah lewat batas waktu (EXIT-08, BR-12).
     * @return array{invoice: ?Invoice}  invoice null = QR diperbarui tanpa biaya
     */
    public function renew(ParkingSession $session): array
    {
        return DB::transaction(function () use ($session) {
            $session = ParkingSession::with('tariff')->lockForUpdate()->findOrFail($session->id);

            if ($session->status->value !== 'paid') {
                throw new ExitException('NOT_PAID', 'Parkir belum lunas.', 409);
            }
            if (now()->lessThanOrEqualTo($session->exit_deadline_at)) {
                throw new ExitException('QR_STILL_VALID', 'QR keluar Anda masih berlaku.', 409);
            }

            $pending = Invoice::where('session_id', $session->id)->where('kind', 'overtime')->where('status', 'pending')->latest('id')->first();
            if ($pending) {
                return ['invoice' => $pending];
            }

            $minutes = (int) floor($session->entered_at->diffInSeconds(now(), true) / 60);
            $fee = $this->calculator->calculate($minutes, $session->tariff);
            $diff = $fee['amount'] - (int) $session->amount_paid;

            if ($diff <= 0) {
                $session->update(['exit_deadline_at' => now()->addMinutes($this->window())]);

                return ['invoice' => null];
            }

            return ['invoice' => $this->invoices->issueOvertime($session, $minutes, $fee['billed_hours'], $diff)];
        });
    }

    /**
     * EXIT-11: keluar manual oleh petugas (tiket hilang / HP mati). Alasan wajib.
     * Tagihan yang masih tertunggak diterima tunai lebih dulu lewat jalur pembayaran yang sama.
     * @return array{collected: int}
     */
    public function manualExit(ParkingSession $session, Gate $gate, int $staffId, string $reason): array
    {
        return DB::transaction(function () use ($session, $gate, $staffId, $reason) {
            $session = ParkingSession::lockForUpdate()->findOrFail($session->id);

            if (! in_array($session->status->value, ['active', 'awaiting_payment', 'paid'], true)) {
                throw new ExitException('NOT_ACTIVE', 'Sesi ini sudah selesai atau dibatalkan.', 409, ['session_id' => $session->id]);
            }

            $collected = $this->settleOutstanding($session, $staffId);
            $session->refresh();

            $this->finalize($session, $gate, $staffId, ['manual' => true, 'reason' => $reason, 'collected' => $collected]);

            return ['collected' => $collected];
        });
    }

    /** STAFF-07: batalkan sesi yang belum dibayar (salah masuk / ganda). Alasan wajib. */
    public function voidSession(ParkingSession $session, int $staffId, string $reason): void
    {
        DB::transaction(function () use ($session, $staffId, $reason) {
            $session = ParkingSession::lockForUpdate()->findOrFail($session->id);

            if (! in_array($session->status->value, ['active', 'awaiting_payment'], true)) {
                throw new ExitException('NOT_VOIDABLE', 'Hanya sesi yang belum dibayar yang dapat dibatalkan.', 409, ['session_id' => $session->id]);
            }

            $invoiceIds = Invoice::where('session_id', $session->id)->pluck('id');
            Invoice::whereIn('id', $invoiceIds)->where('status', 'pending')->update(['status' => 'cancelled']);
            Payment::whereIn('invoice_id', $invoiceIds)->where('status', 'pending')->update(['status' => 'cancelled']);

            $session->update([
                'status' => 'void',
                'exit_token_hash' => null,
                'active_user_key' => null,
                'active_vehicle_key' => null,
            ]);

            ZoneRow::whereKey($session->row_id)->where('occupied', '>', 0)->decrement('occupied');

            DB::table('gate_events')->insert([
                'session_id' => $session->id,
                'gate_id' => $session->entry_gate_id,
                'user_id' => $staffId,
                'event' => 'void',
                'result' => 'success',
                'meta' => json_encode(['reason' => $reason]),
                'created_at' => now(),
            ]);

            DB::table('notifications')->insert([
                'user_id' => $session->user_id,
                'category' => 'parkir',
                'type' => 'session_void',
                'title' => 'Sesi parkir dibatalkan',
                'body' => 'Sesi ' . $session->ticket_no . ' dibatalkan petugas: ' . $reason,
                'data' => json_encode(['ticket' => $session->ulid]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    private function process(string $token, Gate $gate, ?int $staffId): ParkingSession
    {
        $data = $this->parse($token);
        $session = $data ? ParkingSession::where('ulid', $data['s'])->lockForUpdate()->first() : null;

        if (! $session) {
            throw new ExitException('QR_INVALID', 'QR tidak valid. Minta pengguna membuka layar Keluar.', 422);
        }

        $ctx = ['session_id' => $session->id];

        if ($session->status->value === 'exited') {
            throw new ExitException('ALREADY_EXITED', 'QR sudah dipakai. Kendaraan ini sudah keluar.', 409, $ctx);
        }
        if ($session->status->value !== 'paid') {
            throw new ExitException('NOT_PAID', 'Parkir belum lunas.', 409, $ctx);
        }
        if ((int) $data['d'] !== $session->exit_deadline_at->timestamp) {
            throw new ExitException('QR_INVALID', 'QR sudah diganti. Minta pengguna memperbarui QR.', 422, $ctx);
        }
        if (now()->greaterThan($session->exit_deadline_at)) {
            throw new ExitException('EXIT_EXPIRED', 'Melewati batas waktu keluar. Pengguna perlu memperbarui QR keluar.', 409, $ctx);
        }

        return $this->finalize($session, $gate, $staffId);
    }

    // Menyelesaikan keluar: status, slot, log gerbang, notifikasi (dipakai scan QR dan keluar manual)
    private function finalize(ParkingSession $session, Gate $gate, ?int $staffId, array $extraMeta = []): ParkingSession
    {
        $rows = ZoneRow::where('zone_id', $session->zone_id)->where('is_active', true)->lockForUpdate()->get();
        $freeBefore = (int) $rows->sum('capacity') - (int) $rows->sum('occupied');
        $insideBefore = (int) ZoneRow::where('is_active', true)->sum('occupied');

        $session->update([
            'status' => 'exited',
            'exited_at' => now(),
            'exit_gate_id' => $gate->id,
            'exit_token_hash' => null,
            'active_user_key' => null,   // kunci sesi aktif dilepas
            'active_vehicle_key' => null,
        ]);

        // Slot dibebaskan
        ZoneRow::whereKey($session->row_id)->where('occupied', '>', 0)->decrement('occupied');

        DB::table('gate_events')->insert([
            'session_id' => $session->id,
            'gate_id' => $gate->id,
            'user_id' => $staffId,
            'event' => 'exit',
            'result' => 'success',
            'meta' => json_encode($extraMeta + [
                'slots_before' => $freeBefore, 'slots_after' => $freeBefore + 1,
                'inside_before' => $insideBefore, 'inside_after' => max(0, $insideBefore - 1),
            ]),
            'created_at' => now(),
        ]);

        // EXIT-10: notifikasi setelah keluar
        DB::table('notifications')->insert([
            'user_id' => $session->user_id,
            'category' => 'parkir',
            'type' => 'exit_success',
            'title' => 'Keluar parkir berhasil',
            'body' => 'Slot Anda sudah dibebaskan. Terima kasih telah parkir di UBSI Slipi.',
            'data' => json_encode(['ticket' => $session->ulid]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $session->fresh();
    }

    // Terima tunai untuk tagihan yang tertunggak sebelum keluar manual; mengembalikan jumlah yang diterima
    private function settleOutstanding(ParkingSession $session, int $staffId): int
    {
        $session->load('tariff');
        $minutes = (int) floor($session->entered_at->diffInSeconds(now(), true) / 60);
        $fee = $this->calculator->calculate($minutes, $session->tariff);
        $status = $session->status->value;

        if (in_array($status, ['active', 'awaiting_payment'], true)) {
            $invoice = $this->invoices->issue($session);
        } elseif ($status === 'paid' && now()->greaterThan($session->exit_deadline_at) && $fee['amount'] > (int) $session->amount_paid) {
            $invoice = $this->invoices->issueOvertime($session, $minutes, $fee['billed_hours'], $fee['amount'] - (int) $session->amount_paid);
        } else {
            return 0;
        }

        $payment = $this->cashPayment($invoice);
        $this->settlement->markPaid($payment, ['source' => 'staff-manual'], $staffId);

        return (int) $invoice->amount;
    }

    private function cashPayment(Invoice $invoice): Payment
    {
        $existing = Payment::where('invoice_id', $invoice->id)->where('status', 'pending')->where('method', 'cash')->first();
        if ($existing) {
            return $existing;
        }

        // Batalkan percobaan lain (mis. QRIS) sebelum menerima tunai
        Payment::where('invoice_id', $invoice->id)->where('status', 'pending')->update(['status' => 'cancelled']);

        $n = Payment::whereDate('created_at', today())->where('trx_no', 'like', 'CSH-%')->count() + 1;
        do {
            $no = sprintf('CSH-%s-%04d', today()->format('Ymd'), $n++);
        } while (Payment::where('trx_no', $no)->exists());

        return Payment::create([
            'trx_no' => $no,
            'invoice_id' => $invoice->id,
            'method' => 'cash',
            'amount' => $invoice->amount,
            'status' => 'pending',
            'expires_at' => $invoice->expires_at,
        ]);
    }

    private function parse(string $token): ?array
    {
        [$payload, $signature] = array_pad(explode('.', trim($token), 2), 2, '');

        if (! hash_equals($this->sign($payload), $signature)) {
            return null;
        }

        $data = json_decode($this->decode($payload), true);

        return is_array($data) && isset($data['s'], $data['d']) ? $data : null;
    }

    private function window(): int
    {
        return (int) Setting::get('exit_window_minutes', 15); // BR-11
    }

    private function sign(string $payload): string
    {
        return $this->encode(hash_hmac('sha256', $payload, (string) config('app.key'), true));
    }

    private function encode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private function decode(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'), true);
    }
}