<?php
namespace App\Services;

use App\Models\Announcement;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AnnouncementPublisher
{
    /** Kirim notifikasi pengumuman ke pengguna aktif yang tidak mematikannya. @return int jumlah penerima */
    public function publish(Announcement $announcement): int
    {
        $already = Notification::where('type', 'announcement')
            ->where('data', 'like', '%"announcement":' . $announcement->id . '}%')
            ->exists();

        if ($already) {
            return 0;
        }

        $muted = DB::table('user_preferences')->where('announcement_notif', 0)->pluck('user_id');

        $ids = User::whereIn('role', ['mahasiswa', 'dosen', 'staff'])
            ->where('status', 'active')
            ->whereNotIn('id', $muted)
            ->pluck('id');

        $body = Str::limit($announcement->title . '. ' . $announcement->body, 140);
        $now = now();

        foreach ($ids->chunk(500) as $chunk) {
            DB::table('notifications')->insert($chunk->map(fn ($id) => [
                'user_id' => $id,
                'category' => 'parkir',
                'type' => 'announcement',
                'title' => 'Pengumuman parkir',
                'body' => $body,
                'data' => json_encode(['announcement' => $announcement->id]),
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());
        }

        return $ids->count();
    }
}