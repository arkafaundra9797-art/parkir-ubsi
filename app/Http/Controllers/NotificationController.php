<?php
namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    private const CATEGORIES = ['pembayaran' => 'Pembayaran', 'parkir' => 'Parkir', 'akun' => 'Akun'];

    // S19: feed notifikasi
    public function index(Request $request)
    {
        $user = $request->user();
        $kategori = in_array($request->query('kategori'), array_keys(self::CATEGORIES), true) ? $request->query('kategori') : null;

        $query = Notification::where('user_id', $user->id)
            ->when($kategori, fn ($q) => $q->where('category', $kategori));

        $unread = (clone $query)->whereNull('read_at')->count();
        $items = $query->latest('created_at')->latest('id')->limit(100)->get();

        // NOTIF-01: Hari ini / Kemarin / Minggu ini (dan lebih lama)
        $today = today();
        $groups = $items->groupBy(function ($n) use ($today) {
            $day = $n->created_at->copy()->startOfDay();

            return match (true) {
                $day->equalTo($today) => 'Hari ini',
                $day->equalTo($today->copy()->subDay()) => 'Kemarin',
                $day->greaterThan($today->copy()->subDays(7)) => 'Minggu ini',
                default => 'Lebih lama',
            };
        });

        return view('pages.notifications', [
            'groups' => $groups,
            'unread' => $unread,
            'kategori' => $kategori,
            'categories' => self::CATEGORIES,
        ]);
    }

    // Buka item: tandai dibaca, lalu ikuti deep link bila ada (NOTIF-04)
    public function read(Request $request, Notification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 404);

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        $url = $notification->actionUrl();

        return $url ? redirect($url) : back();
    }

    public function readAll(Request $request)
    {
        Notification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }
}