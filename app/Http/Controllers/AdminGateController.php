<?php
namespace App\Http\Controllers;

use App\Models\Gate;
use App\Models\Setting;
use App\Services\GateToken;
use App\Support\Audit;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminGateController extends Controller
{
    // ADMIN-09
    public function index()
    {
        return view('pages.admin-gates', ['gates' => Gate::orderBy('type')->orderBy('id')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9]+$/', 'unique:gates,code'],
            'name' => ['required', 'string', 'max:60'],
            'type' => ['required', 'in:entry,exit'],
        ], [
            'code.required' => 'Kode gerbang wajib diisi.',
            'code.regex' => 'Kode gerbang hanya huruf besar dan angka.',
            'code.unique' => 'Kode gerbang sudah dipakai.',
            'name.required' => 'Nama gerbang wajib diisi.',
        ]);

        $gate = Gate::create($data + [
            'qr_secret' => Str::random(64),
            'key_version' => 1,
            'manual_code' => $this->newManualCode(),
            'is_active' => true,
        ]);
        Audit::log('gate_create', 'gate', $gate->id, null, $data);

        return back()->with('status', "Gerbang {$gate->code} dibuat.");
    }

    public function update(Request $request, Gate $gate)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60']], ['name.required' => 'Nama gerbang wajib diisi.']);
        $active = $request->boolean('active');

        // Jangan sampai tidak ada gerbang aktif sejenis
        if (! $active && $gate->is_active
            && Gate::where('type', $gate->type)->where('is_active', true)->where('id', '!=', $gate->id)->doesntExist()) {
            return back()->withErrors(['gate' => 'Gerbang ' . ($gate->type === 'entry' ? 'masuk' : 'keluar') . ' aktif terakhir tidak boleh dinonaktifkan.']);
        }

        $before = ['name' => $gate->name, 'active' => $gate->is_active];
        $gate->update(['name' => trim($data['name']), 'is_active' => $active]);
        Audit::log('gate_update', 'gate', $gate->id, $before, ['name' => $gate->name, 'active' => $active]);

        return back()->with('status', "Gerbang {$gate->code} disimpan.");
    }

    // Rotasi kunci: QR dan kode manual lama langsung tidak berlaku
    public function rotate(Gate $gate)
    {
        $before = ['key_version' => $gate->key_version];

        $gate->update([
            'qr_secret' => Str::random(64),
            'key_version' => $gate->key_version + 1,
            'manual_code' => $this->newManualCode(),
        ]);

        Audit::log('gate_rotate', 'gate', $gate->id, $before, ['key_version' => $gate->key_version]);

        return back()->with('status', "Kunci {$gate->code} dirotasi (versi {$gate->key_version}). Cetak ulang papan QR.");
    }

    // Papan QR (PDF) untuk gerbang masuk
    public function board(Gate $gate, GateToken $tokens)
    {
        abort_unless($gate->type === 'entry' && $gate->is_active, 404);

        $svg = (new Writer(new ImageRenderer(new RendererStyle(600, 0), new SvgImageBackEnd())))
            ->writeString($tokens->make($gate));

        $logoPath = public_path('images/logo-ubsi.png');

        $html = view('pdf.gate-board', [
            'gate' => $gate,
            'qr' => 'data:image/svg+xml;base64,' . base64_encode($svg),
            'logo' => extension_loaded('gd') && is_file($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null,
            'operator' => Setting::get('operator_name', 'Pengelola Parkir UBSI Slipi'),
        ])->render();

        $pdf = new Dompdf(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]);
        $pdf->loadHtml($html);
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        Audit::log('gate_board_print', 'gate', $gate->id, null, ['key_version' => $gate->key_version]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="papan-qr-' . $gate->code . '.pdf"',
        ]);
    }

    private function newManualCode(): string
    {
        do {
            $code = sprintf('%06d', random_int(0, 999999));
        } while (Gate::where('manual_code', $code)->exists());

        return $code;
    }
}