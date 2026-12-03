<?php
namespace App\Http\Controllers;

use App\Models\Gate;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\InvoiceService;
use App\Services\OperatingHoursService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CashController extends Controller
{
    // S13: layar bayar tunai
    public function show(Request $request, Invoice $invoice, InvoiceService $invoices, OperatingHoursService $hoursService)
    {
        abort_unless($invoice->user_id === $request->user()->id, 404);

        $invoices->expireStale($request->user());
        $invoice->refresh()->load('session.zone');

        if ($invoice->status->value !== 'pending') {
            return redirect()->route('pay.show', $invoice);
        }

        $payment = $invoice->payments()->where('status', 'pending')->where('method', 'cash')->latest('id')->first();
        if (! $payment || ! $payment->cash_code) {
            return redirect()->route('pay.show', $invoice);
        }

        // Antrean = pembayaran tunai pending yang lebih dulu dan masih berlaku
        $queue = Payment::where('method', 'cash')
            ->where('status', 'pending')
            ->where('id', '<', $payment->id)
            ->where('expires_at', '>', now())
            ->count();

        $today = collect($hoursService->weekly())->firstWhere('today', true);
        $service = $today && ! $today['closed']
            ? now()->translatedFormat('l') . ' ' . $today['time'] . ' WIB'
            : 'Tutup hari ini';

        $exitGate = Gate::where('type', 'exit')->where('is_active', true)->orderBy('id')->first();
        $place = $exitGate ? 'Dekat Gerbang Keluar · ' . Str::after($exitGate->name, 'Keluar ') : 'Dekat Gerbang Keluar';

        return view('pages.pay-cash', [
            'invoice' => $invoice,
            'payment' => $payment,
            'remaining' => max(0, (int) now()->diffInSeconds($invoice->expires_at, false)),
            'total' => max(1, (int) $invoice->issued_at->diffInSeconds($invoice->expires_at, true)),
            'queueText' => $queue === 0 ? 'Tidak ada antrean' : $queue . ' orang · estimasi ±' . (int) ceil($queue * 1.5) . ' menit',
            'service' => $service,
            'place' => $place,
        ]);
    }
}