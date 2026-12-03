@use('App\Support\Fmt')
@php $input = 'h-[52px] w-full rounded-[14px] border border-white/22 bg-white/12 px-4 text-[15px] text-white outline-none placeholder:text-white/40'; @endphp
<x-layouts.admin title="Tarif" active="tariffs">

    @if ($errors->any())
        <p class="rounded-[16px] border border-[#FF6B7A]/50 bg-[#FF6B7A]/12 px-4 py-3 text-[14px] text-[#FF9FB0]">{{ $errors->first() }}</p>
    @endif

    @if ($current)
        <div class="flex flex-col gap-3 rounded-[28px] border border-[#3ddb99]/40 bg-white/8 p-5">
            <div class="flex items-center justify-between">
                <p class="text-[18px] font-semibold">Tarif Berlaku Sekarang · Sepeda Motor</p>
                <p class="text-[12px] text-white/55">sejak {{ $current->effective_from->translatedFormat('j M Y') }}</p>
            </div>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                @foreach ([
                    ['1 jam pertama', Fmt::rupiah($current->first_hour_fee)],
                    ['Tiap jam berikutnya', Fmt::rupiah($current->next_hour_fee)],
                    ['Maksimal per hari', Fmt::rupiah($current->daily_max)],
                    ['Gratis', $current->free_minutes . ' menit'],
                ] as [$label, $value])
                    <div class="rounded-[18px] border border-white/20 bg-white/8 p-3">
                        <p class="text-[12px] text-white/60">{{ $label }}</p>
                        <p class="text-[20px] font-semibold">{{ $value }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Tarif baru --}}
    <form method="POST" action="{{ route('admin.tariffs.store') }}" class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-5">
        @csrf
        <p class="text-[18px] font-semibold">Tetapkan Tarif Baru</p>
        <div class="grid gap-3 md:grid-cols-2">
            @foreach ([
                ['first_hour_fee', 'Tarif jam pertama (Rp)', $current->first_hour_fee ?? 2000],
                ['next_hour_fee', 'Tarif tiap jam berikutnya (Rp)', $current->next_hour_fee ?? 1000],
                ['daily_max', 'Maksimal per hari (Rp)', $current->daily_max ?? 6000],
                ['free_minutes', 'Menit gratis (toleransi)', $current->free_minutes ?? 0],
            ] as [$name, $label, $default])
                <label class="flex flex-col gap-1">
                    <span class="text-[13px] font-medium text-white/80">{{ $label }}</span>
                    <input name="{{ $name }}" type="number" min="0" inputmode="numeric" value="{{ old($name, $default) }}" class="{{ $input }}">
                </label>
            @endforeach
            <label class="flex flex-col gap-1 md:col-span-2">
                <span class="text-[13px] font-medium text-white/80">Mulai berlaku</span>
                <input name="effective_from" type="date" min="{{ $minDate }}" value="{{ old('effective_from', $minDate) }}" class="{{ $input }} [color-scheme:dark]">
            </label>
        </div>
        <p class="text-[12px] text-white/55">Tarif lama otomatis berakhir sehari sebelumnya. Sesi yang sedang berjalan tetap memakai tarif saat kendaraan masuk.</p>
        <button class="h-[52px] self-start rounded-[14px] bg-white px-6 text-[15px] font-semibold text-navy">Simpan Tarif Baru</button>
    </form>

    {{-- Riwayat --}}
    <div class="flex flex-col gap-2 rounded-[28px] border border-white/30 bg-white/8 p-5">
        <p class="text-[18px] font-semibold">Riwayat Tarif</p>
        @foreach ($tariffs as $t)
            @php
                [$text, $color] = $t->effective_from->greaterThan(today()) ? ['Terjadwal', '#6ED4F0']
                    : (($t->effective_to === null || $t->effective_to->greaterThanOrEqualTo(today())) ? ['Berlaku', '#3ddb99'] : ['Berakhir', '#9aa3d6']);
            @endphp
            @unless ($loop->first)
                <div class="h-px bg-white/10"></div>
            @endunless
            <div class="flex flex-wrap items-center justify-between gap-2 py-1">
                <div>
                    <p class="text-[15px] font-semibold">{{ Fmt::rupiah($t->first_hour_fee) }} + {{ Fmt::rupiah($t->next_hour_fee) }}/jam · maks {{ Fmt::rupiah($t->daily_max) }}</p>
                    <p class="text-[12px] text-white/55">
                        {{ $t->effective_from->translatedFormat('j M Y') }}{{ $t->effective_to ? ' – ' . $t->effective_to->translatedFormat('j M Y') : ' sampai seterusnya' }}
                        · gratis {{ $t->free_minutes }} menit · oleh {{ $names[$t->created_by] ?? 'sistem' }}
                    </p>
                </div>
                <span class="rounded-full border px-3 py-1 text-[12px] font-semibold" style="color: {{ $color }}; background: {{ $color }}29; border-color: {{ $color }}8c">{{ $text }}</span>
            </div>
        @endforeach
    </div>

</x-layouts.admin>