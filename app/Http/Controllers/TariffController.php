<?php
namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Tariff;
use App\Services\FeeCalculator;
use App\Services\OperatingHoursService;
use App\Support\Fmt;

class TariffController extends Controller
{
    private const DEFAULT_RULES = [
        'Wajib membawa STNK dan tiket digital.',
        'Parkir hanya di area yang ditandai.',
        'Zona Dosen khusus pemegang akses dosen.',
        'Tiket hilang? Hubungi petugas di gerbang.',
    ];

    public function index(FeeCalculator $calculator, OperatingHoursService $hoursService)
    {
        $tariff = Tariff::current()->first();

        // Simulasi dihitung server dengan rumus yang sama untuk tagihan sungguhan
        $simulations = [];
        if ($tariff) {
            foreach ([1, 2, 3, 5, 8] as $hours) {
                $result = $calculator->calculate($hours * 60, $tariff);
                $simulations[$hours] = [
                    'amount' => Fmt::rupiah($result['amount']),
                    'breakdown' => $result['breakdown'],
                ];
            }
        }

        $hours = $hoursService->weekly();
        $today = collect($hours)->firstWhere('today', true);

        $cashNote = $today && ! $today['closed']
            ? 'Bayar di loket keluar (' . now()->translatedFormat('l') . ' ' . str_replace(' – ', '–', $today['time']) . '). Uang pas disarankan.'
            : 'Bayar di loket keluar saat jam operasional. Uang pas disarankan.';

        return view('pages.tariff', [
            'tariff' => $tariff,
            'simulations' => $simulations,
            'hours' => $hours,
            'gateOpen' => $hoursService->gateOpen(),
            'rules' => json_decode((string) Setting::get('parking_rules'), true) ?: self::DEFAULT_RULES,
            'cashNote' => $cashNote,
            'isFinal' => Setting::get('tariff_final') === '1', // TARIF-07
        ]);
    }
}