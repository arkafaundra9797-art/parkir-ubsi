<?php
namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\Setting;
use Illuminate\Console\Command;

class PruneNotifications extends Command
{
    protected $signature = 'notifications:prune';
    protected $description = 'Hapus notifikasi yang lebih lama dari masa retensi (BR-21, default 30 hari)';

    public function handle(): int
    {
        $days = (int) Setting::get('notif_retention_days', 30);
        $deleted = Notification::where('created_at', '<', now()->subDays($days))->delete();

        $this->info("{$deleted} notifikasi dihapus.");

        return self::SUCCESS;
    }
}