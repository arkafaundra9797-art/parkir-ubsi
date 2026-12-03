<?php
namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminHoursController extends Controller
{
    private const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    private const TIME = '/^([01]\d|2[0-3]):[0-5]\d$/';

    // ADMIN-07: jam operasional dan kalender libur
    public function index()
    {
        return view('pages.admin-hours', [
            'days' => DB::table('operating_hours')->orderBy('day_of_week')->get(),
            'holidays' => DB::table('holidays')->where('date', '>=', today()->toDateString())->orderBy('date')->get(),
            'names' => self::DAYS,
        ]);
    }

    public function update(Request $request)
    {
        $input = $request->input('days', []);
        $rows = [];
        $errors = [];

        foreach (self::DAYS as $d => $name) {
            $r = $input[$d] ?? [];
            $closed = ! empty($r['closed']);
            $open = (string) ($r['open'] ?? '');
            $close = (string) ($r['close'] ?? '');

            if (! $closed) {
                if (! preg_match(self::TIME, $open) || ! preg_match(self::TIME, $close)) {
                    $errors[] = "{$name}: jam buka dan tutup wajib diisi.";
                    continue;
                }
                if ($close <= $open) {
                    $errors[] = "{$name}: jam tutup harus setelah jam buka.";
                    continue;
                }
            }

            $rows[$d] = ['closed' => $closed, 'open' => $closed ? null : $open . ':00', 'close' => $closed ? null : $close . ':00'];
        }

        if ($errors) {
            return back()->withErrors(['days' => implode(' ', $errors)])->withInput();
        }

        $before = DB::table('operating_hours')->orderBy('day_of_week')->get()->map(fn ($r) => (array) $r)->all();

        DB::transaction(function () use ($rows) {
            foreach ($rows as $d => $r) {
                DB::table('operating_hours')->where('day_of_week', $d)->update([
                    'is_closed' => $r['closed'],
                    'open_time' => $r['open'],
                    'close_time' => $r['close'],
                ]);
            }
        });

        Audit::log('hours_update', 'operating_hours', null, $before, $rows);

        return back()->with('status', 'Jam operasional disimpan.');
    }

    public function storeHoliday(Request $request)
    {
        $closed = $request->boolean('closed');
        $timeRule = $closed ? ['nullable'] : ['required', 'date_format:H:i'];

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'unique:holidays,date'],
            'name' => ['required', 'string', 'max:80'],
            'open' => $timeRule,
            'close' => $timeRule,
        ], [
            'date.required' => 'Tanggal libur wajib diisi.',
            'date.after_or_equal' => 'Tanggal libur tidak boleh di masa lalu.',
            'date.unique' => 'Tanggal itu sudah ada di kalender libur.',
            'name.required' => 'Nama hari libur wajib diisi.',
            'open.required' => 'Isi jam buka khusus, atau centang "Tutup penuh".',
            'close.required' => 'Isi jam tutup khusus, atau centang "Tutup penuh".',
        ]);

        if (! $closed && $data['close'] <= $data['open']) {
            return back()->withErrors(['close' => 'Jam tutup harus setelah jam buka.'])->withInput();
        }

        $id = DB::table('holidays')->insertGetId([
            'date' => $data['date'],
            'name' => trim($data['name']),
            'is_closed' => $closed,
            'open_time' => $closed ? null : $data['open'] . ':00',
            'close_time' => $closed ? null : $data['close'] . ':00',
        ]);

        Audit::log('holiday_create', 'holiday', $id, null, ['date' => $data['date'], 'name' => $data['name'], 'closed' => $closed]);

        return back()->with('status', 'Hari libur ditambahkan.');
    }

    public function destroyHoliday(int $holiday)
    {
        $row = DB::table('holidays')->where('id', $holiday)->first();
        abort_unless($row, 404);

        DB::table('holidays')->where('id', $holiday)->delete();
        Audit::log('holiday_delete', 'holiday', $holiday, (array) $row);

        return back()->with('status', 'Hari libur dihapus.');
    }
}