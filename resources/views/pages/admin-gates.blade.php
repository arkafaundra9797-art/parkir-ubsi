@php $input = 'h-[48px] rounded-[12px] border border-white/22 bg-white/12 px-3 text-[14px] text-white outline-none'; @endphp
<x-layouts.admin title="Gerbang & QR" active="gates">

    @if ($errors->any())
        <p class="rounded-[16px] border border-[#FF6B7A]/50 bg-[#FF6B7A]/12 px-4 py-3 text-[14px] text-[#FF9FB0]">{{ $errors->first() }}</p>
    @endif

    @foreach ($gates as $gate)
        <div class="flex flex-col gap-4 rounded-[28px] border border-white/30 bg-white/8 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <span class="rounded-full border border-white/25 bg-white/10 px-3 py-1 text-[13px] font-semibold">{{ $gate->code }}</span>
                    <span class="text-[13px] text-white/60">{{ $gate->type === 'entry' ? 'Gerbang masuk' : 'Gerbang keluar' }} · kunci versi {{ $gate->key_version }}</span>
                </div>
                @if ($gate->type === 'entry')
                    <div class="text-right">
                        <p class="text-[12px] text-white/55">Kode manual</p>
                        <p class="text-[26px] font-semibold tracking-[6px]">{{ $gate->manual_code }}</p>
                    </div>
                @endif
            </div>

            <form method="POST" action="{{ route('admin.gates.update', $gate) }}" class="flex flex-wrap items-center gap-3">
                @csrf
                <input name="name" value="{{ $gate->name }}" class="{{ $input }} min-w-[200px] flex-1">
                <label class="flex items-center gap-2 text-[14px] font-medium">
                    <input type="checkbox" name="active" value="1" @checked($gate->is_active) class="size-5 accent-[#4a5cff]">Aktif
                </label>
                <button class="h-[48px] rounded-[12px] bg-white px-5 text-[14px] font-semibold text-navy">Simpan</button>
            </form>

            <div class="flex flex-wrap gap-2">
                @if ($gate->type === 'entry' && $gate->is_active)
                    <a href="{{ route('admin.gates.board', $gate) }}" class="flex h-[48px] items-center rounded-[12px] border border-white/25 bg-white/10 px-5 text-[14px] font-semibold">Cetak Papan QR (PDF)</a>
                @endif
                <form method="POST" action="{{ route('admin.gates.rotate', $gate) }}"
                    onsubmit="return confirm('Rotasi kunci {{ $gate->code }}? QR dan kode manual lama langsung tidak berlaku. Cetak ulang papan QR setelahnya.')">
                    @csrf
                    <button class="h-[48px] rounded-[12px] border border-[#FFC74D]/60 bg-[#FFC74D]/12 px-5 text-[14px] font-semibold text-[#FFC74D]">Rotasi Kunci</button>
                </form>
            </div>
        </div>
    @endforeach

    <form method="POST" action="{{ route('admin.gates.store') }}" class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-5">
        @csrf
        <p class="text-[18px] font-semibold">Tambah Gerbang</p>
        <div class="flex flex-wrap gap-2">
            <input name="code" placeholder="Kode, mis. IN2" value="{{ old('code') }}" class="{{ $input }} w-[130px] uppercase">
            <input name="name" placeholder="Nama gerbang" value="{{ old('name') }}" class="{{ $input }} min-w-[200px] flex-1">
            <select name="type" class="{{ $input }} [color-scheme:dark]">
                <option value="entry" @selected(old('type') === 'entry')>Masuk</option>
                <option value="exit" @selected(old('type') === 'exit')>Keluar</option>
            </select>
        </div>
        <p class="text-[12px] text-white/55">Kunci rahasia dan kode manual dibuat otomatis. Rotasi kunci dipakai bila papan QR hilang atau tersebar.</p>
        <button class="h-[52px] self-start rounded-[14px] bg-white px-6 text-[15px] font-semibold text-navy">Tambah</button>
    </form>

</x-layouts.admin>  