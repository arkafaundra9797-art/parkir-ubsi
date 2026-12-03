<?php
namespace App\Services;

use App\Enums\SessionStatus;
use App\Models\Invoice;
use App\Models\ParkingSession;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Support\Fmt;
use DomainException;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function __construct(private FeeCalculator $calculator) {}

    /** Buat invoice parkir, atau pakai ulang yang masih berlaku (PAY-01). */
    public function issue(ParkingSession $session): Invoice
    {
        return DB::transaction(function () use ($session) {
            $this->expireStale($session->user);

            $session = ParkingSession::with(['tariff', 'zone'])->lockForUpdate()->findOrFail($session->id);

            if (! in_array($session->status->value, ['active', 'awaiting_payment'], true)) {
                throw new DomainException('Tagihan hanya bisa dibuat untuk parkir yang sedang berjalan.');
            }

            $existing = $session->invoices()->where('kind', 'parking')->where('status', 'pending')->latest('id')->first();
            if ($existing) {
                return $existing;
            }

            // Nominal dihitung sekali lalu dikunci (BR-09), memakai tarif saat masuk
            $minutes = (int) floor($session->entered_at->diffInSeconds(now(), true) / 60);
            $fee = $this->calculator->calculate($minutes, $session->tariff);

            $invoice = $this->create($session, [
                'kind' => 'parking',
                'duration_minutes' => $minutes,
                'billed_hours' => $fee['billed_hours'],
                'amount' => $fee['amount'],
            ]);

            $session->update(['status' => 'awaiting_payment']);

            $this->notify($session, 'invoice_created', 'Tagihan parkir dibuat',
                'Estimasi ' . Fmt::rupiah($fee['amount']) . ' untuk durasi ' . Fmt::duration($minutes) . ' di ' . $session->zone->name . '.', $invoice);

            return $invoice;
        });
    }

    /** Invoice tambahan saat keluar melewati batas waktu (BR-12). Status sesi tetap LUNAS. */
    public function issueOvertime(ParkingSession $session, int $minutes, int $billedHours, int $amount): Invoice
    {
        $invoice = $this->create($session, [
            'kind' => 'overtime',
            'duration_minutes' => $minutes,
            'billed_hours' => $billedHours,
            'amount' => $amount,
        ]);

        $this->notify($session, 'invoice_overtime', 'Tarif tambahan parkir',
            'Melewati batas keluar. Tagihan tambahan ' . Fmt::rupiah($amount) . ' (durasi ' . Fmt::duration($minutes) . ').', $invoice);

        return $invoice;
    }

    /** Invoice pending yang lewat masa berlaku jadi EXPIRED; sesi kembali AKTIF bila perlu. */
    public function expireStale(?User $user = null): void
    {
        DB::transaction(function () use ($user) {
            $stale = Invoice::where('status', 'pending')
                ->where('expires_at', '<=', now())
                ->when($user, fn ($q) => $q->where('user_id', $user->id))
                ->lockForUpdate()
                ->get();

            foreach ($stale as $invoice) {
                $invoice->update(['status' => 'expired']);

                Payment::where('invoice_id', $invoice->id)->where('status', 'pending')->update(['status' => 'cancelled']);

                $session = $invoice->session;
                if ($session
                    && $session->status === SessionStatus::AwaitingPayment
                    && ! $session->invoices()->where('status', 'pending')->exists()) {
                    $session->update(['status' => 'active']);
                }
            }
        });
    }

    private function create(ParkingSession $session, array $attrs): Invoice
    {
        $attrs += [
            'session_id' => $session->id,
            'user_id' => $session->user_id,
            'status' => 'pending',
            'issued_at' => now(),
            'expires_at' => now()->addMinutes((int) Setting::get('invoice_ttl_minutes', 15)),
        ];

        // Invoice parkir ulang untuk sesi yang sama diberi akhiran -2, -3 (BR-23)
        if ($attrs['kind'] === 'parking') {
            $first = $session->invoices()->where('kind', 'parking')->oldest('id')->first();

            if ($first && preg_match('/^(INV-\d{8}-\d{4})/', $first->invoice_no, $m)) {
                $count = $session->invoices()->where('kind', 'parking')->count();

                return Invoice::create($attrs + ['invoice_no' => $m[1] . '-' . ($count + 1)]);
            }
        }

        $n = Invoice::whereDate('issued_at', today())->count() + 1;

        for ($try = 0; $try < 5; $try++, $n++) {
            $no = sprintf('INV-%s-%04d', today()->format('Ymd'), $n);

            if (! Invoice::where('invoice_no', $no)->exists()) {
                return Invoice::create($attrs + ['invoice_no' => $no]);
            }
        }

        throw new DomainException('Gagal membuat nomor tagihan. Coba lagi.');
    }

    private function notify(ParkingSession $session, string $type, string $title, string $body, Invoice $invoice): void
    {
        DB::table('notifications')->insert([
            'user_id' => $session->user_id,
            'category' => 'pembayaran',
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => json_encode(['invoice' => $invoice->ulid]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}