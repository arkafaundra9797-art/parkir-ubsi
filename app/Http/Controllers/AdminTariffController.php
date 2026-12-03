<?php
namespace App\Http\Controllers;

use App\Models\Tariff;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminTariffController extends Controller
{
    // ADMIN-06: tarif berversi
    public function index()
    {
        $tariffs = Tariff::where('vehicle_type', 'motor')->orderByDesc('effective_from')->orderByDesc('id')->get();

        return view('pages.admin-tariffs', [
            'tariffs' => $tariffs,
            'current' => Tariff::current()->first(),
            'names' => User::whereIn('id', $tariffs->pluck('created_by')->filter())->pluck('name', 'id'),
            'minDate' => $this->minDate(),
        ]);
    }

    public function store(Request $request)
    {
        $minDate = $this->minDate();

        $data = $request->validate([
            'first_hour_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'next_hour_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'daily_max' => ['required', 'integer', 'min:0', 'max:10000000', 'gte:first_hour_fee'],
            'free_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'effective_from' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $minDate],
        ], [
            'first_hour_fee.required' => 'Tarif jam pertama wajib diisi.',
            'next_hour_fee.required' => 'Tarif jam berikutnya wajib diisi.',
            'daily_max.required' => 'Maksimal per hari wajib diisi.',
            'daily_max.gte' => 'Maksimal per hari tidak boleh lebih kecil dari tarif jam pertama.',
            'free_minutes.required' => 'Menit gratis wajib diisi (isi 0 bila tidak ada).',
            'effective_from.required' => 'Tanggal mulai berlaku wajib diisi.',
            'effective_from.after_or_equal' => 'Tanggal mulai paling cepat ' . Carbon::parse($minDate)->translatedFormat('j M Y') . ' dan harus setelah tarif terakhir.',
            '*.integer' => 'Isi dengan angka bulat.',
        ]);

        $before = Tariff::current()->first()?->only(['first_hour_fee', 'next_hour_fee', 'daily_max', 'free_minutes']);

        DB::transaction(function () use ($data, $request, $before) {
            $from = Carbon::parse($data['effective_from']);

            // Tarif sebelumnya berakhir sehari sebelum tarif baru berlaku
            Tariff::where('vehicle_type', 'motor')
                ->where('effective_from', '<', $from)
                ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $from))
                ->get()
                ->each(fn ($t) => $t->update(['effective_to' => $from->copy()->subDay()]));

            $tariff = Tariff::create([
                'vehicle_type' => 'motor',
                'first_hour_fee' => $data['first_hour_fee'],
                'next_hour_fee' => $data['next_hour_fee'],
                'daily_max' => $data['daily_max'],
                'free_minutes' => $data['free_minutes'],
                'effective_from' => $from,
                'created_by' => $request->user()->id,
            ]);

            Audit::log('tariff_create', 'tariff', $tariff->id, $before, $data);
        });

        return back()->with('status', 'Tarif baru disimpan dan berlaku mulai ' . Carbon::parse($data['effective_from'])->translatedFormat('j M Y') . '.');
    }

    // Tarif baru harus berlaku mulai hari ini, dan setelah tanggal berlaku tarif terakhir
    private function minDate(): string
    {
        $latest = Tariff::where('vehicle_type', 'motor')->max('effective_from');

        return max(today()->toDateString(), $latest ? Carbon::parse($latest)->addDay()->toDateString() : '1970-01-01');
    }
}