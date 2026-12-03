<?php
namespace App\Http\Controllers;

use App\Models\Gate;
use App\Models\Invoice;
use App\Models\ParkingSession;
use App\Models\Setting;
use App\Support\Fmt;
use Dompdf\Dompdf;
use Illuminate\Http\Request;

class ReceiptController extends Controller
{
    // GET /sessions/{session}/receipt.pdf
    public function show(Request $request, ParkingSession $session)
    {
        abort_unless($session->user_id === $request->user()->id, 404);
        abort_unless($session->paid_at !== null, 404); // struk hanya ada setelah lunas

        $session->load(['vehicle', 'zone', 'row', 'entryGate']);
        $exitGate = $session->exit_gate_id ? Gate::find($session->exit_gate_id) : null;

        // Satu baris per invoice yang sudah dibayar (parkir dan tarif tambahan)
        $lines = Invoice::with('payments')
            ->where('session_id', $session->id)
            ->where('status', 'paid')
            ->orderBy('paid_at')
            ->get()
            ->map(function ($invoice) {
                $payment = $invoice->payments->first(fn ($p) => $p->status->value === 'success');

                return [
                    'label' => $invoice->kind === 'overtime' ? 'Tarif tambahan' : 'Tarif parkir',
                    'invoice_no' => $invoice->invoice_no,
                    'trx_no' => $payment?->trx_no ?? '-',
                    'method' => $invoice->paid_method === 'cash' ? 'Tunai' : 'QRIS',
                    'paid_at' => $invoice->paid_at,
                    'amount' => $invoice->amount,
                ];
            });

        $end = $session->exited_at ?? $session->paid_at;
        $minutes = (int) floor($session->entered_at->diffInSeconds($end, true) / 60);

        $logoPath = public_path('images/logo-ubsi.png');
        $logo = extension_loaded('gd') && is_file($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $html = view('pdf.receipt', [
            'session' => $session,
            'exitGate' => $exitGate,
            'lines' => $lines,
            'duration' => Fmt::duration($minutes),
            'total' => (int) $session->amount_paid,
            'operator' => Setting::get('operator_name', 'Pengelola Parkir UBSI Slipi'),
            'logo' => $logo,
        ])->render();

        $pdf = new Dompdf(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]);
        $pdf->loadHtml($html);
        $pdf->setPaper('A5', 'portrait');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="struk-' . $session->ticket_no . '.pdf"',
        ]);
    }
}