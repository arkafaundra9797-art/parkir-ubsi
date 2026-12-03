<?php
namespace App\Http\Controllers;

use App\Models\ParkingSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    public function show(Request $request, ParkingSession $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id, 404);

        $ticket->load(['vehicle', 'zone', 'row', 'entryGate', 'tariff']);

        // Perubahan slot saat masuk (S08 "Setelah Anda Masuk")
        $meta = json_decode((string) DB::table('gate_events')
            ->where('session_id', $ticket->id)
            ->where('event', 'entry')
            ->where('result', 'success')
            ->value('meta'), true);

        return view('pages.ticket', ['ticket' => $ticket, 'meta' => $meta]);
    }
}