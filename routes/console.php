<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Kedaluwarsakan invoice yang lewat masa berlaku (PAY-12)
Schedule::command('invoices:expire')->everyMinute();

// Pengingat batas keluar, 5 menit sebelum habis (NOTIF-08)
Schedule::command('notifications:exit-reminders')->everyMinute();

// Notifikasi untuk pengumuman terjadwal yang sudah mulai tayang (ADMIN-08)
Schedule::command('notifications:publish-announcements')->everyMinute();

// Hapus notifikasi lewat masa retensi (NOTIF-07)
Schedule::command('notifications:prune')->dailyAt('02:00');