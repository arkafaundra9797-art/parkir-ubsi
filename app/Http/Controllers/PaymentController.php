<?php
namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Payments\GatewayManager;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class PaymentController extends Controller
{
    // S11: pilih metode pembayaran
    public function show(Request $request, Invoice $invoice, InvoiceService $invoices, GatewayManager $gateways)
    {
        $this->milikSendiri($request, $invoice);

        $invoices->expireStale($request->user());
        $invoice->refresh()->load('session.zone');

        return view('pages.pay', [
            'invoice' => $invoice,
            'qrisAvailable' => $gateways->available(),
        ]);
    }

    // Pilih metode: buat atau pakai ulang percobaan bayar
    public function start(Request $request, Invoice $invoice, InvoiceService $invoices, GatewayManager $gateways)
    {
        $this->milikSendiri($request, $invoice);

        $data = $request->validate(
            ['method' => ['required', 'in:qris,cash']],
            ['method.required' => 'Pilih metode pembayaran.', 'method.in' => 'Metode tidak valid.']
        );

        $invoices->expireStale($request->user());
        $invoice->refresh();

        if ($invoice->status->value !== 'pending') {
            return redirect()->route('pay.show', $invoice)->with('status', 'Tagihan sudah tidak berlaku.');
        }

        if ($data['method'] === 'qris' && ! $gateways->available()) {
            return redirect()->route('pay.show', $invoice)->with('status', 'QRIS belum tersedia saat ini. Silakan bayar tunai di loket.');
        }

        $payment = DB::transaction(fn () => $this->attempt($invoice, $data['method']));

        $target = $data['method'] === 'qris' ? 'pay.qris' : 'pay.cash';
        if (Route::has($target)) {
            return redirect()->route($target, $invoice);
        }

        $nama = $data['method'] === 'qris' ? 'QRIS' : 'Tunai';

        return redirect()->route('pay.show', $invoice)
            ->with('status', "Metode {$nama} dipilih ({$payment->trx_no}).");
    }

    private function attempt(Invoice $invoice, string $method): Payment
    {
        $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);

        $same = Payment::where('invoice_id', $invoice->id)
            ->where('status', 'pending')
            ->where('method', $method)
            ->first();

        // PAY-11: ganti metode membatalkan percobaan sebelumnya pada invoice yang sama
        Payment::where('invoice_id', $invoice->id)
            ->where('status', 'pending')
            ->when($same, fn ($q) => $q->where('id', '!=', $same->id))
            ->update(['status' => 'cancelled']);

        if ($same) {
            return $same; // metode sama: nominal dan masa berlaku tetap
        }

        return Payment::create([
            'trx_no' => $this->trxNo($method),
            'invoice_id' => $invoice->id,
            'method' => $method,
            'amount' => $invoice->amount,
            'status' => 'pending',
            'cash_code' => $method === 'cash' ? $this->cashCode() : null,
            'expires_at' => $invoice->expires_at,
        ]);
    }

    // BR-23: TRX untuk QRIS, CSH untuk tunai
    private function trxNo(string $method): string
    {
        $prefix = $method === 'cash' ? 'CSH' : 'TRX';
        $n = Payment::whereDate('created_at', today())->where('trx_no', 'like', $prefix . '-%')->count() + 1;

        do {
            $no = sprintf('%s-%s-%04d', $prefix, today()->format('Ymd'), $n++);
        } while (Payment::where('trx_no', $no)->exists());

        return $no;
    }

    // BR-15: 6 digit, unik di antara kode yang masih aktif
    private function cashCode(): string
    {
        do {
            $code = sprintf('%06d', random_int(0, 999999));
        } while (Payment::where('cash_code', $code)->where('status', 'pending')->exists());

        return $code;
    }

    private function milikSendiri(Request $request, Invoice $invoice): void
    {
        abort_unless($invoice->user_id === $request->user()->id, 404);
    }
}