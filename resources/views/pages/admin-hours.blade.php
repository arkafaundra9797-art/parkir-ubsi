@php $input = 'h-[52px] rounded-[14px] border border-white/22 bg-white/12 px-3 text-[15px] text-white outline-none disabled:opacity-40 [color-scheme:dark]'; @endphp
<x-layouts.admin title="Jam Operasional" active="hours">

    @if ($errors->any())
        <p class="rounded-[16px] border border-[#FF6B7A]/50 bg-[#FF6B7A]/12 px-4 py-3 text-[14px] text-[#FF9FB0]">{{ $errors->first() }}</p>
    @endif

    {{-- Jam mingguan --}}
    <form method="POST" action="{{ route('admin.hours.update') }}" class="flex flex-col gap-2 rounded-[28px] border border-white/30 bg-white/8 p-5">
        @csrf
        <p class="text-[18px] font-semibold">Jam Operasional Mingguan</p>

        @foreach ($days as $d)
            @php
                $n = $d->day_of_week;
                $closed = old('days') !== null ? ! empty(old("days.$n.closed")) : (bool) $d->is_closed;
                $open = old("days.$n.open", substr($d->open_time ?? '06:00:00', 0, 5));
                $close = old("days.$n.close", substr($d->close_time ?? '21:00:00', 0, 5));
            @endphp
            <div x-data="{ closed: {{ $closed ? 'true' : 'false' }} }" class="flex flex-wrap items-center gap-3 rounded-[18px] bg-white/5 px-4 py-3">
                <span class="w-[80px] text-[15px] font-semibold">{{ $names[$n] }}</span>
                <label class="flex items-center gap-2 text-[14px] text-white/80">
                    <input type="checkbox" name="days[{{ $n }}][closed]" value="1" x-model="closed" @checked($closed) class="size-5 accent-[#4a5cff]">Tutup
                </label>
                <input type="time" name="days[{{ $n }}][open]" value="{{ $open }}" :disabled="closed" class="{{ $input }}">
                <span class="text-white/50">sampai</span>
                <input type="time" name="days[{{ $n }}][close]" value="{{ $close }}" :disabled="closed" class="{{ $input }}">
            </div>
        @endforeach

        <p class="text-[12px] text-white/55">Hari berurutan dengan jam sama otomatis digabung di tampilan pengguna (mis. "Senin – Jumat").</p>
        <button class="h-[52px] self-start rounded-[14px] bg-white px-6 text-[15px] font-semibold text-navy">Simpan Jam</button>
    </form>

    {{-- Kalender libur --}}
    <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-5">
        <p class="text-[18px] font-semibold">Kalender Hari Libur</p>

        @forelse ($holidays as $h)
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-[18px] bg-white/5 px-4 py-3">
                <div>
                    <p class="text-[15px] font-semibold">{{ $h->name }}</p>
                    <p class="text-[12px] text-white/55">
                        {{ \Illuminate\Support\Carbon::parse($h->date)->translatedFormat('l, j M Y') }} ·
                        {{ $h->is_closed ? 'Tutup penuh' : 'Buka ' . substr($h->open_time, 0, 5) . ' – ' . substr($h->close_time, 0, 5) }}
                    </p>
                </div>
                <form method="POST" action="{{ route('admin.holidays.delete', $h->id) }}" onsubmit="return confirm('Hapus hari libur ini?')">
                    @csrf
                    <button class="h-[44px] rounded-[14px] border border-[#FF6B7A]/60 bg-[#FF6B7A]/12 px-4 text-[13px] font-semibold text-[#FF9FB0]">Hapus</button>
                </form>
            </div>
        @empty
            <p class="py-3 text-center text-[13px] text-white/55">Belum ada hari libur terjadwal.</p>
        @endforelse

        <form method="POST" action="{{ route('admin.holidays.store') }}" x-data="{ closed: {{ old('name') === null || old('closed') ? 'true' : 'false' }} }" class="flex flex-col gap-3 border-t border-white/12 pt-4">
            @csrf
            <p class="text-[15px] font-semibold">Tambah Hari Libur</p>
            <div class="grid gap-2 md:grid-cols-2">
                <input type="date" name="date" value="{{ old('date') }}" min="{{ today()->format('Y-m-d') }}" class="{{ $input }}">
                <input name="name" value="{{ old('name') }}" placeholder="Nama hari libur" autocomplete="off" class="{{ $input }} [color-scheme:normal]">
            </div>
            <label class="flex items-center gap-2 text-[14px] text-white/85">
                <input type="checkbox" name="closed" value="1" x-model="closed" @checked(old('name') === null || old('closed')) class="size-5 accent-[#4a5cff]">Tutup penuh
            </label>
            <div class="flex flex-wrap items-center gap-2" x-show="!closed" x-cloak>
                <span class="text-[13px] text-white/65">Jam khusus:</span>
                <input type="time" name="open" value="{{ old('open') }}" :disabled="closed" class="{{ $input }}">
                <span class="text-white/50">sampai</span>
                <input type="time" name="close" value="{{ old('close') }}" :disabled="closed" class="{{ $input }}">
            </div>
            <button class="h-[52px] self-start rounded-[14px] bg-white px-6 text-[15px] font-semibold text-navy">Tambah</button>
        </form>
    </div>

</x-layouts.admin>