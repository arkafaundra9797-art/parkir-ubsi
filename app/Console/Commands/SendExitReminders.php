<?php
namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\ParkingSession;
use App\Support\Prefs;
use Illuminate\Console\Command;

class SendExitReminders extends Command
{
    protected $signature = 'notifications:exit-reminders';
    protected $description = 'Kirim "Segera keluar gerbang" 5 menit sebelum batas keluar';

    public function handle(): int
    {
        $sent = 0;

        $sessions = ParkingSession::where('status', 'paid')
            ->whereBetween('exit_deadline_at', [now(), now()->addMinutes(5)])
            ->get();

        foreach ($sessions as $s) {
            $already = Notification::where('user_id', $s->user_id)
                ->where('type', 'exit_reminder')
                ->where('data', 'like', '%"stage":"final"%')
                ->where('data', 'like', '%' . $s->ulid . '%')
                ->exists();

            if ($already || ! Prefs::enabled($s->user_id, 'exit_reminder')) {
                continue;
            }

            Notification::create([
                'user_id' => $s->user_id,
                'category' => 'parkir',
                'type' => 'exit_reminder',
                'title' => 'Segera keluar gerbang',
                'body' => 'Batas keluar ' . $s->exit_deadline_at->format('H.i') . ' WIB. Lewat dari itu, tarif tambahan berlaku.',
                'data' => ['session' => $s->ulid, 'stage' => 'final'],
            ]);
            $sent++;
        }

        $this->info("{$sent} pengingat dikirim.");

        return self::SUCCESS;
    }
}