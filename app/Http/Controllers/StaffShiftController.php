<?php
namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class StaffShiftController extends Controller
{
    // STAFF-08: transaksi tunai yang saya terima pada tanggal terpilih
    public function index(Request $request)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        $date = $request->query('date') ? Carbon::createFromFormat('Y-m-d', $request->query('date')) : today();

        $payments = Payment::with('invoice.session')
            ->where('method', 'cash')
            ->where('status', 'success')
            ->where('confirmed_by', $request->user()->id)
            ->whereDate('paid_at', $date)
            ->orderBy('paid_at')
            ->get();

        return view('pages.staff-shift', [
            'date' => $date,
            'payments' => $payments,
            'total' => (int) $payments->sum('amount'),
        ]);
    }
}