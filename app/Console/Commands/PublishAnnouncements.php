<?php
namespace App\Console\Commands;

use App\Models\Announcement;
use App\Services\AnnouncementPublisher;
use Illuminate\Console\Command;

class PublishAnnouncements extends Command
{
    protected $signature = 'notifications:publish-announcements';
    protected $description = 'Kirim notifikasi untuk pengumuman yang sudah mulai tayang';

    public function handle(AnnouncementPublisher $publisher): int
    {
        $sent = 0;

        foreach (Announcement::active()->get() as $announcement) {
            $sent += $publisher->publish($announcement);
        }

        $this->info("{$sent} notifikasi pengumuman dikirim.");

        return self::SUCCESS;
    }
}