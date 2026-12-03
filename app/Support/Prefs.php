<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

class Prefs
{
    // $key: exit_reminder | slot_alert | announcement_notif
    public static function enabled(int $userId, string $key): bool
    {
        $value = DB::table('user_preferences')->where('user_id', $userId)->value($key);

        return $value === null ? true : (bool) $value;
    }
}