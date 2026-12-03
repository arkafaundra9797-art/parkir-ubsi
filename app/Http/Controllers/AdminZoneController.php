<?php
namespace App\Http\Controllers;

use App\Models\Zone;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminZoneController extends Controller
{
    private const ROLES = ['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen', 'staff' => 'Staff'];

    // ADMIN-05
    public function index()
    {
        return view('pages.admin-zones', [
            'zones' => Zone::with(['rows' => fn ($q) => $q->orderBy('sort_order')])->orderBy('sort_order')->get(),
            'roles' => self::ROLES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9]+$/', 'unique:zones,code'],
            'name' => ['required', 'string', 'max:60'],
            'sort_order' => ['required', 'integer', 'between:0,50'],
        ], [
            'code.required' => 'Kode zona wajib diisi.',
            'code.regex' => 'Kode zona hanya huruf besar dan angka.',
            'code.unique' => 'Kode zona sudah dipakai.',
            'name.required' => 'Nama zona wajib diisi.',
        ]);

        $zone = Zone::create($data + ['allowed_roles' => [], 'capacity' => 0, 'is_active' => false]);
        Audit::log('zone_create', 'zone', $zone->id, null, $data);

        return back()->with('status', 'Zona dibuat (nonaktif). Tambahkan baris, pilih peran, lalu aktifkan.');
    }

    public function update(Request $request, Zone $zone)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'sort_order' => ['required', 'integer', 'between:0,50'],
            'rows.*.capacity' => ['required', 'integer', 'between:0,500'],
            'rows.*.sort_order' => ['required', 'integer', 'between:0,100'],
            'rows.*.pair_group' => ['nullable', 'integer', 'between:1,50'],
        ], ['*.required' => 'Ada isian yang kosong.', '*.integer' => 'Isi angka bulat.', '*.between' => 'Angka di luar rentang yang diizinkan.']);

        $zone->load('rows');
        $active = $request->boolean('active');
        $roles = array_values(array_intersect(array_keys(self::ROLES), (array) $request->input('roles', [])));
        $rowsInput = (array) $request->input('rows', []);
        $errors = [];

        if ($active && ! $roles) {
            $errors[] = 'Pilih minimal satu peran untuk zona aktif.';
        }

        if ($active) {
            foreach (Zone::where('id', '!=', $zone->id)->where('is_active', true)->get() as $other) {
                $dup = array_intersect($roles, $other->allowed_roles ?? []);
                if ($dup) {
                    $errors[] = 'Peran ' . implode(', ', $dup) . " sudah dipakai zona {$other->name}.";
                }
            }
        }

        if (! $active && $zone->rows->sum('occupied') > 0) {
            $errors[] = 'Zona masih berisi motor, tidak bisa dinonaktifkan.';
        }

        foreach ($zone->rows as $row) {
            $in = $rowsInput[$row->id] ?? null;
            if (! $in) {
                continue;
            }
            if ((int) $in['capacity'] < $row->occupied) {
                $errors[] = "Baris {$row->code}: kapasitas tidak boleh di bawah motor yang sedang parkir ({$row->occupied}).";
            }
            if (empty($in['active']) && $row->occupied > 0) {
                $errors[] = "Baris {$row->code}: masih ada {$row->occupied} motor, tidak bisa dinonaktifkan.";
            }
        }

        if ($errors) {
            return back()->withErrors(['zone' => implode(' ', $errors)]);
        }

        $before = ['name' => $zone->name, 'roles' => $zone->allowed_roles, 'active' => $zone->is_active,
            'rows' => $zone->rows->mapWithKeys(fn ($r) => [$r->code => ['cap' => $r->capacity, 'on' => $r->is_active]])->all()];

        DB::transaction(function () use ($zone, $request, $rowsInput, $roles, $active) {
            foreach ($zone->rows as $row) {
                if (! isset($rowsInput[$row->id])) {
                    continue;
                }
                $in = $rowsInput[$row->id];
                $row->update([
                    'capacity' => (int) $in['capacity'],
                    'sort_order' => (int) $in['sort_order'],
                    'pair_group' => ($in['pair_group'] ?? '') !== '' ? (int) $in['pair_group'] : null,
                    'is_active' => ! empty($in['active']),
                ]);
            }

            $zone->update([
                'name' => trim($request->input('name')),
                'sort_order' => (int) $request->input('sort_order'),
                'allowed_roles' => $roles,
                'is_active' => $active,
                'capacity' => (int) $zone->rows()->where('is_active', true)->sum('capacity'),
            ]);
        });

        Audit::log('zone_update', 'zone', $zone->id, $before, ['name' => $zone->name, 'roles' => $roles, 'active' => $active, 'rows' => $rowsInput]);

        return back()->with('status', "Zona {$zone->name} disimpan.");
    }

    public function storeRow(Request $request, Zone $zone)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:6', 'regex:/^[A-Z0-9]+$/', Rule::unique('zone_rows', 'code')->where('zone_id', $zone->id)],
            'capacity' => ['required', 'integer', 'between:1,500'],
            'sort_order' => ['required', 'integer', 'between:0,100'],
            'pair_group' => ['nullable', 'integer', 'between:1,50'],
        ], [
            'code.required' => 'Kode baris wajib diisi.',
            'code.regex' => 'Kode baris hanya huruf besar dan angka.',
            'code.unique' => 'Kode baris sudah ada di zona ini.',
            'capacity.required' => 'Kapasitas baris wajib diisi.',
        ]);

        $row = $zone->rows()->create($data + ['occupied' => 0, 'is_active' => true]);
        $zone->update(['capacity' => (int) $zone->rows()->where('is_active', true)->sum('capacity')]);
        Audit::log('zone_row_create', 'zone_row', $row->id, null, $data + ['zone' => $zone->code]);

        return back()->with('status', "Baris {$row->code} ditambahkan ke {$zone->name}.");
    }
}