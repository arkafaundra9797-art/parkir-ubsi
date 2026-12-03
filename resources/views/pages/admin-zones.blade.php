@php $input = 'h-[44px] rounded-[12px] border border-white/22 bg-white/12 px-3 text-[14px] text-white outline-none'; @endphp
<x-layouts.admin title="Zona" active="zones">

    @if ($errors->any())
        <p class="rounded-[16px] border border-[#FF6B7A]/50 bg-[#FF6B7A]/12 px-4 py-3 text-[14px] text-[#FF9FB0]">{{ $errors->first() }}</p>
    @endif

    @foreach ($zones as $zone)
        <div class="flex flex-col gap-4 rounded-[28px] border border-white/30 bg-white/8 p-5">
            <form method="POST" action="{{ route('admin.zones.update', $zone) }}" class="flex flex-col gap-4">
                @csrf
                <div class="flex flex-wrap items-center gap-3">
                    <span class="rounded-full border border-white/25 bg-white/10 px-3 py-1 text-[13px] font-semibold">{{ $zone->code }}</span>
                    <input name="name" value="{{ $zone->name }}" class="{{ $input }} min-w-[200px] flex-1">
                    <label class="flex items-center gap-2 text-[13px] text-white/75">Urutan
                        <input name="sort_order" type="number" value="{{ $zone->sort_order }}" class="{{ $input }} w-[80px]">
                    </label>
                    <label class="flex items-center gap-2 text-[14px] font-medium">
                        <input type="checkbox" name="active" value="1" @checked($zone->is_active) class="size-5 accent-[#4a5cff]">Aktif
                    </label>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <span class="text-[13px] font-medium text-white/70">Peran yang diizinkan:</span>
                    @foreach ($roles as $value => $label)
                        <label class="flex items-center gap-2 text-[14px]">
                            <input type="checkbox" name="roles[]" value="{{ $value }}" @checked(in_array($value, $zone->allowed_roles ?? [], true)) class="size-5 accent-[#4a5cff]">{{ $label }}
                        </label>
                    @endforeach
                </div>

                <div class="overflow-x-auto">
                    <div class="grid min-w-[560px] grid-cols-[70px_70px_1fr_1fr_1fr_60px] items-center gap-2 text-[12px] font-semibold text-white/55">
                        <span>Baris</span><span>Terisi</span><span>Kapasitas</span><span>Urutan</span><span>Pasangan</span><span>Aktif</span>
                    </div>
                    @foreach ($zone->rows as $row)
                        <div class="mt-2 grid min-w-[560px] grid-cols-[70px_70px_1fr_1fr_1fr_60px] items-center gap-2">
                            <span class="text-[15px] font-semibold">{{ $row->code }}</span>
                            <span class="text-[14px] text-white/70">{{ $row->occupied }}</span>
                            <input name="rows[{{ $row->id }}][capacity]" type="number" min="0" value="{{ $row->capacity }}" class="{{ $input }}">
                            <input name="rows[{{ $row->id }}][sort_order]" type="number" min="0" value="{{ $row->sort_order }}" class="{{ $input }}">
                            <input name="rows[{{ $row->id }}][pair_group]" type="number" min="1" value="{{ $row->pair_group }}" placeholder="-" class="{{ $input }}">
                            <input type="checkbox" name="rows[{{ $row->id }}][active]" value="1" @checked($row->is_active) class="size-5 accent-[#4a5cff]">
                        </div>
                    @endforeach
                </div>

                <p class="text-[12px] text-white/55">Kapasitas zona = jumlah kapasitas baris aktif ({{ $zone->rows->where('is_active', true)->sum('capacity') }} slot). Baris dengan nomor pasangan sama ditumpuk berdampingan di peta.</p>
                <button class="h-[52px] self-start rounded-[14px] bg-white px-6 text-[15px] font-semibold text-navy">Simpan Zona</button>
            </form>

            <form method="POST" action="{{ route('admin.zones.rows.store', $zone) }}" class="flex flex-wrap items-end gap-2 border-t border-white/12 pt-4">
                @csrf
                <p class="w-full text-[14px] font-semibold">Tambah Baris</p>
                <input name="code" placeholder="Kode, mis. M10" class="{{ $input }} w-[130px] uppercase">
                <input name="capacity" type="number" min="1" placeholder="Kapasitas" class="{{ $input }} w-[110px]">
                <input name="sort_order" type="number" min="0" placeholder="Urutan" value="{{ ($zone->rows->max('sort_order') ?? 0) + 1 }}" class="{{ $input }} w-[90px]">
                <input name="pair_group" type="number" min="1" placeholder="Pasangan" class="{{ $input }} w-[100px]">
                <button class="h-[44px] rounded-[12px] border border-white/25 bg-white/10 px-5 text-[14px] font-semibold">Tambah</button>
            </form>
        </div>
    @endforeach

    <form method="POST" action="{{ route('admin.zones.store') }}" class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-5">
        @csrf
        <p class="text-[18px] font-semibold">Tambah Zona Baru</p>
        <div class="flex flex-wrap gap-2">
            <input name="code" placeholder="Kode, mis. VIP2" value="{{ old('code') }}" class="{{ $input }} w-[140px] uppercase">
            <input name="name" placeholder="Nama zona" value="{{ old('name') }}" class="{{ $input }} min-w-[200px] flex-1">
            <input name="sort_order" type="number" min="0" placeholder="Urutan" value="{{ old('sort_order', $zones->count() + 1) }}" class="{{ $input }} w-[100px]">
        </div>
        <p class="text-[12px] text-white/55">Zona baru dibuat nonaktif. Tambahkan baris, pilih peran, lalu aktifkan.</p>
        <button class="h-[52px] self-start rounded-[14px] bg-white px-6 text-[15px] font-semibold text-navy">Buat Zona</button>
    </form>

</x-layouts.admin>