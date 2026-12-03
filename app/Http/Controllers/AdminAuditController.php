<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAuditController extends Controller
{
    // ADMIN-13: hanya baca
    public function index(Request $request)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        $action = (string) $request->query('action');
        $q = trim((string) $request->query('q'));
        $date = (string) $request->query('date');

        $logs = DB::table('audit_logs as a')
            ->leftJoin('users as u', 'u.id', '=', 'a.actor_id')
            ->select('a.*', 'u.name as actor_name', 'u.role as actor_role')
            ->when($action !== '', fn ($query) => $query->where('a.action', $action))
            ->when($q !== '', fn ($query) => $query->where('u.name', 'like', "%{$q}%"))
            ->when($date !== '', fn ($query) => $query->whereDate('a.created_at', $date))
            ->orderByDesc('a.id')
            ->simplePaginate(25)
            ->withQueryString();

        return view('pages.admin-audit', [
            'logs' => $logs,
            'actions' => DB::table('audit_logs')->select('action')->distinct()->orderBy('action')->pluck('action'),
            'action' => $action,
            'q' => $q,
            'date' => $date,
        ]);
    }
}