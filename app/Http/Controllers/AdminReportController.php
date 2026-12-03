<?php
namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\ReportService;
use App\Support\Audit;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class AdminReportController extends Controller
{
    // ADMIN-11
    public function index(Request $request, ReportService $reports)
    {
        [$from, $to] = $this->range($request);

        return view('pages.admin-reports', ['report' => $reports->build($from, $to)]);
    }

    public function export(Request $request, ReportService $reports)
    {
        [$from, $to] = $this->range($request);
        $data = $reports->build($from, $to);
        $format = $request->query('format') === 'pdf' ? 'pdf' : 'csv';
        $name = 'laporan-parkir-' . $from->format('Ymd') . '-' . $to->format('Ymd');

        Audit::log('report_export', 'report', null, null, ['format' => $format, 'from' => $from->toDateString(), 'to' => $to->toDateString()]);

        if ($format === 'pdf') {
            $pdf = new Dompdf(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]);
            $pdf->loadHtml(view('pdf.report', [
                'report' => $data,
                'operator' => Setting::get('operator_name', 'Pengelola Parkir UBSI Slipi'),
            ])->render());
            $pdf->setPaper('A4', 'landscape');
            $pdf->render();

            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $name . '.pdf"',
            ]);
        }

        // CSV berpemisah titik koma dengan BOM agar langsung terbuka rapi di Excel
        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $put = fn (array $row) => fputcsv($out, $row, ';');

            $put(['LAPORAN PARKIR UBSI SLIPI']);
            $put(['Periode', $data['from']->format('d/m/Y'), $data['to']->format('d/m/Y')]);
            $put([]);

            $put(['HARIAN']);
            $put(['Tanggal', 'Masuk', 'Keluar', 'Transaksi QRIS', 'Pendapatan QRIS', 'Transaksi Tunai', 'Pendapatan Tunai', 'Total']);
            foreach ($data['days'] as $d) {
                $put([$d['date']->format('d/m/Y'), $d['in'], $d['out'], $d['qris_n'], $d['qris'], $d['cash_n'], $d['cash'], $d['qris'] + $d['cash']]);
            }
            $t = $data['totals'];
            $put(['TOTAL', $t['in'], $t['out'], $t['qris_n'], $t['qris'], $t['cash_n'], $t['cash'], $t['total']]);
            $put([]);

            $put(['PER METODE']);
            $put(['Metode', 'Transaksi', 'Pendapatan']);
            $put(['QRIS', $t['qris_n'], $t['qris']]);
            $put(['Tunai', $t['cash_n'], $t['cash']]);
            $put([]);

            $put(['PER ZONA']);
            $put(['Zona', 'Sesi', 'Transaksi', 'Pendapatan']);
            foreach ($data['zones'] as $z) {
                $put([$z['name'], $z['sessions'], $z['trx'], $z['total']]);
            }
            $put([]);

            $put(['PER PETUGAS (TUNAI DIKONFIRMASI)']);
            $put(['Petugas', 'Transaksi', 'Total']);
            foreach ($data['staff'] as $s) {
                $put([$s['name'], $s['n'], $s['total']]);
            }

            fclose($out);
        }, $name . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], ['to.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);

        $from = Carbon::parse($data['from'] ?? now()->startOfMonth()->toDateString());
        $to = Carbon::parse($data['to'] ?? today()->toDateString());

        if ($from->diffInDays($to, true) > 92) {
            throw ValidationException::withMessages(['to' => 'Rentang laporan maksimal 93 hari.']);
        }

        return [$from, $to];
    }
}