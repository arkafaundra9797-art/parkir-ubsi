<?php
namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\User;
use App\Payments\GatewayManager;
use App\Services\PaymentSettlement;
use App\Support\Audit;
use Illuminate\Http\Request;

class AdminTransactionController extends Controller
{
    private const NEEDS_REVIEW = ['%"review"%', '%review_resolved%'];

    // ADMIN-10
    public function index(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $from = $request->query('from') ?: today()->toDateString();
        $to = $request->query('to') ?: $from;
        $method = in_array($request->query('method'), ['qris', 'cash'], true) ? $request->query('method') : null;
        $status = in_array($request->query('status'), ['pending', 'success', 'failed', 'expired', 'cancelled'], true) ? $request->query('status') : null;
        $review = $request->boolean('review');
        $q = trim((string) $request->query('q'));

        $query = Payment::with('invoice.session')
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->when($method, fn ($qq) => $qq->where('method', $method))
            ->when($status, fn ($qq) => $qq->where('status', $status))
            ->when($review, fn ($qq) => $qq->where('raw_payload', 'like', self::NEEDS_REVIEW[0])->where('raw_payload', 'not like', self::NEEDS_REVIEW[1]))
            ->when($q !== '', fn ($qq) => $qq->where(fn ($w) => $w
                ->where('trx_no', 'like', "%{$q}%")
                ->orWhereHas('invoice', fn ($i) => $i->where('invoice_no', 'like', "%{$q}%")
                    ->orWhereHas('session', fn ($s) => $s->where('plate_snapshot', 'like', "%{$q}%")))))
            ->latest('id');

        $successTotal = (int) (clone $query)->where('status', 'success')->sum('amount');
        $payments = $query->simplePaginate(25)->withQueryString();

        return view('pages.admin-transactions', [
            'payments' => $payments,
            'successTotal' => $successTotal,
            'reviewCount' => Payment::where('raw_payload', 'like', self::NEEDS_REVIEW[0])->where('raw_payload', 'not like', self::NEEDS_REVIEW[1])->count(),
            'staff' => User::whereIn('id', $payments->pluck('confirmed_by')->filter()->unique())->pluck('name', 'id'),
            'filters' => compact('from', 'to', 'method', 'status', 'review', 'q'),
        ]);
    }

    // Pencocokan dengan gateway untuk transaksi QRIS yang masih menunggu
    public function check(Payment $payment, GatewayManager $gateways, PaymentSettlement $settlement)
    {
        abort_unless($payment->status->value === 'pending' && $payment->method->value === 'qris', 409);

        $result = $gateways->driver()->checkStatus($payment);

        if ($result === 'success') {
            $settlement->markPaid($payment, ['source' => 'admin-check']);
        } elseif (in_array($result, ['failed', 'expired'], true)) {
            $payment->update(['status' => $result]);
        }

        Audit::log('payment_check', 'payment', $payment->id, ['status' => 'pending'], ['gateway_status' => $result]);

        $message = ['success' => 'Gateway: pembayaran sudah diterima dan dilunasi.', 'pending' => 'Gateway: belum ada pembayaran.']
            [$result] ?? "Gateway: status {$result}.";

        return back()->with('status', "{$payment->trx_no}. {$message}");
    }

    // Tandai transaksi "perlu tinjauan" sudah ditinjau
    public function resolve(Request $request, Payment $payment)
    {
        $note = $request->validate(
            ['note' => ['required', 'string', 'min:3', 'max:255']],
            ['note.required' => 'Catatan tinjauan wajib diisi.', 'note.min' => 'Catatan minimal 3 karakter.']
        )['note'];

        $payload = (array) $payment->raw_payload;
        $payload['review_resolved'] = ['by' => $request->user()->name, 'at' => now()->toIso8601String(), 'note' => $note];
        $payment->update(['raw_payload' => $payload]);

        Audit::log('payment_review_resolve', 'payment', $payment->id, null, ['note' => $note]);

        return back()->with('status', "{$payment->trx_no} ditandai selesai ditinjau.");
    }
}