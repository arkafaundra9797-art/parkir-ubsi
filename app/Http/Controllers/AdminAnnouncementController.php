<?php
namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Services\AnnouncementPublisher;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AdminAnnouncementController extends Controller
{
    // ADMIN-08
    public function index()
    {
        return view('pages.admin-announcements', [
            'announcements' => Announcement::orderByDesc('starts_at')->limit(50)->get(),
        ]);
    }

    public function store(Request $request, AnnouncementPublisher $publisher)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:500'],
            'level' => ['required', 'in:info,warning,important'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
        ], [
            'title.required' => 'Judul wajib diisi.',
            'body.required' => 'Isi pengumuman wajib diisi.',
            'starts_at.required' => 'Waktu mulai tayang wajib diisi.',
            'ends_at.after' => 'Waktu berakhir harus setelah waktu mulai.',
        ]);

        $announcement = Announcement::create([
            'title' => trim($data['title']),
            'body' => trim($data['body']),
            'level' => $data['level'],
            'starts_at' => Carbon::createFromFormat('Y-m-d\TH:i', $data['starts_at']),
            'ends_at' => $data['ends_at'] ? Carbon::createFromFormat('Y-m-d\TH:i', $data['ends_at']) : null,
            'created_by' => $request->user()->id,
        ]);

        // Sudah waktunya tayang: kirim notifikasi sekarang; yang dijadwalkan dikirim scheduler
        $sent = $announcement->starts_at->lessThanOrEqualTo(now()) ? $publisher->publish($announcement) : 0;

        Audit::log('announcement_create', 'announcement', $announcement->id, null, ['title' => $announcement->title, 'level' => $announcement->level]);

        return back()->with('status', $sent > 0
            ? "Pengumuman tayang dan {$sent} notifikasi dikirim."
            : 'Pengumuman disimpan.');
    }

    public function end(Announcement $announcement)
    {
        $announcement->update(['ends_at' => now()]);
        Audit::log('announcement_end', 'announcement', $announcement->id);

        return back()->with('status', 'Pengumuman diakhiri.');
    }

    public function destroy(Announcement $announcement)
    {
        Audit::log('announcement_delete', 'announcement', $announcement->id, ['title' => $announcement->title]);
        $announcement->delete();

        return back()->with('status', 'Pengumuman dihapus.');
    }
}