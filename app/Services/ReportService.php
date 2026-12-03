<?php
namespace App\Services;

use App\Models\Invoice;
use App\Models\ParkingSession;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function build(Carbon $from, Carbon $to): array
    {
        $f = $from->toDateString();
        $t = $to->toDateString();

        $revenue = Invoice::where('status', 'paid')
            ->whereBetween(DB::raw('DATE(paid_at)'), [$f, $t])
            ->selectRaw('DATE(paid_at) as d, paid_method as m, COUNT(*) as n, SUM(amount) as total')
            ->groupBy('d', 'm')
            ->get();

        $in = ParkingSession::whereBetween('entry_date', [$f, $t])
            ->selectRaw('entry_date as d, COUNT(*) as n')->groupBy('d')->pluck('n', 'd');

        $out = ParkingSession::whereBetween(DB::raw('DATE(exited_at)'), [$f, $t])
            ->selectRaw('DATE(exited_at) as d, COUNT(*) as n')->groupBy('d')->pluck('n', 'd');

        $days = [];
        foreach (CarbonPeriod::create($from, $to) as $day) {
            $d = $day->toDateString();
            $q = $revenue->first(fn ($r) => (string) $r->d === $d && $r->m === 'qris');
            $c = $revenue->first(fn ($r) => (string) $r->d === $d && $r->m === 'cash');

            $days[] = [
                'date' => $day->copy(),
                'in' => (int) ($in[$d] ?? 0),
                'out' => (int) ($out[$d] ?? 0),
                'qris_n' => (int) ($q->n ?? 0),
                'qris' => (int) ($q->total ?? 0),
                'cash_n' => (int) ($c->n ?? 0),
                'cash' => (int) ($c->total ?? 0),
            ];
        }

        $zones = DB::table('invoices as i')
            ->join('parking_sessions as s', 's.id', '=', 'i.session_id')
            ->join('zones as z', 'z.id', '=', 's.zone_id')
            ->where('i.status', 'paid')
            ->whereBetween(DB::raw('DATE(i.paid_at)'), [$f, $t])
            ->selectRaw('z.name as name, COUNT(DISTINCT s.id) as sessions, COUNT(*) as trx, SUM(i.amount) as total')
            ->groupBy('z.id', 'z.name')
            ->get()
            ->map(fn ($r) => ['name' => $r->name, 'sessions' => (int) $r->sessions, 'trx' => (int) $r->trx, 'total' => (int) $r->total])
            ->all();

        $staff = DB::table('payments as p')
            ->join('users as u', 'u.id', '=', 'p.confirmed_by')
            ->where('p.method', 'cash')
            ->where('p.status', 'success')
            ->whereBetween(DB::raw('DATE(p.paid_at)'), [$f, $t])
            ->selectRaw('u.name as name, COUNT(*) as n, SUM(p.amount) as total')
            ->groupBy('u.id', 'u.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['name' => $r->name, 'n' => (int) $r->n, 'total' => (int) $r->total])
            ->all();

        $days = collect($days);

        return [
            'from' => $from,
            'to' => $to,
            'days' => $days->all(),
            'zones' => $zones,
            'staff' => $staff,
            'totals' => [
                'in' => $days->sum('in'),
                'out' => $days->sum('out'),
                'qris_n' => $days->sum('qris_n'),
                'qris' => $days->sum('qris'),
                'cash_n' => $days->sum('cash_n'),
                'cash' => $days->sum('cash'),
                'total' => $days->sum('qris') + $days->sum('cash'),
            ],
        ];
    }
}