<x-layouts.main title="Peta Parkir" active="map">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <a href="{{ route('beranda') }}" aria-label="Kembali" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="back" /></a>
        <p class="text-[17px] font-semibold">Peta Parkir</p>
        <span class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="info" /></span>
    </div>

    {{-- Filter zona --}}
    @php
        $chips = collect([['href' => route('map'), 'label' => 'Semua', 'active' => ! $selected]])
            ->concat($zones->map(fn ($z) => [
                'href' => route('map', ['zona' => $z['code']]),
                'label' => $z['short'],
                'active' => $selected && $selected['code'] === $z['code'],
            ]));
    @endphp
    <div class="flex gap-2 overflow-x-auto">
        @foreach ($chips as $chip)
            <a href="{{ $chip['href'] }}" class="shrink-0 rounded-full px-[14px] py-[9px] text-[13px] {{ $chip['active'] ? 'bg-white font-semibold text-navy' : 'border border-white/22 bg-white/8 font-medium text-white/80' }}">{{ $chip['label'] }}</a>
        @endforeach
    </div>

    {{-- Bagian yang diperbarui otomatis tiap 15 detik --}}
    <div data-live="map-page" class="flex flex-col gap-[18px]">

        <div class="flex gap-[10px]">
            <x-ui.stat-tile icon="check" :value="$stats['free']" label="Kosong" />
            <x-ui.stat-tile icon="in" :value="$stats['taken']" label="Terisi" />
            <x-ui.stat-tile icon="parking" :value="$stats['capacity']" label="Kapasitas" />
        </div>

        {{-- Denah Lahan --}}
        <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-4">
            <div class="flex flex-col gap-0.5">
                <p class="text-[16px] font-semibold">Denah Lahan</p>
                <p class="text-[12px] text-white/60">UBSI Slipi · 20 × 25 m · ±500 m²</p>
            </div>

            <div class="flex items-center gap-[14px] text-[11px] font-medium text-white/75">
                <span class="flex items-center gap-[6px]"><span class="size-[10px] rounded-[3px] bg-[#3ddb99]"></span>Kosong</span>
                <span class="flex items-center gap-[6px]"><span class="size-[10px] rounded-[3px] bg-[#FF6B7A]/55"></span>Terisi</span>
                <span class="flex items-center gap-[6px]"><span class="size-[10px] rounded-[3px] border-[1.5px] border-[#6ED4F0] bg-[#4A5CFF]/90"></span>Motor Anda</span>
            </div>

            <div class="flex flex-col gap-2 rounded-[20px] border border-white/14 bg-[#050A29]/45 p-[10px]">
                <div class="flex h-[26px] items-center justify-center rounded-[10px] border border-white/20 bg-white/14 text-[10px] font-semibold text-white/75">LOBI KAMPUS</div>

                @foreach ($shown as $zone)
                    <div class="flex flex-col gap-2 {{ $loop->first ? '' : 'mt-1' }}">
                        <div class="flex items-center justify-between text-[10px]">
                            <span class="font-semibold text-white/85">{{ mb_strtoupper($zone['name']) }}</span>
                            <span class="font-medium text-white/55">{{ $zone['capacity'] }} slot · {{ $zone['free'] }} kosong</span>
                        </div>
                        <div class="flex flex-col gap-3">
                            @foreach ($zone['groups'] as $group)
                                <div class="flex flex-col gap-[2px]">
                                    @foreach ($group as $row)
                                        <div class="flex items-center gap-[6px]">
                                            <span class="flex h-[18px] w-[14px] shrink-0 items-center justify-center text-[9px] font-medium text-white/50">{{ $row['code'] }}</span>
                                            <div class="flex min-w-0 flex-1 gap-[2px]">
                                                @foreach ($row['cells'] as $i => $filled)
                                                    <span class="h-[18px] min-w-0 flex-1 rounded-[3px] {{ $row['mine'] === $i ? 'border-2 border-[#6ED4F0] bg-[#4A5CFF]/90' : ($filled ? 'bg-[#FF6B7A]/55' : 'bg-[#3ddb99]') }}"></span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="flex items-center justify-between">
                    <span class="rounded-full border border-[#3ddb99]/50 bg-[#3ddb99]/18 px-[10px] py-[5px] text-[10px] font-semibold">↓ MASUK · Scan QR</span>
                    <span class="rounded-full border border-[#FF6B7A]/50 bg-[#FF6B7A]/18 px-[10px] py-[5px] text-[10px] font-semibold">KELUAR ↑</span>
                </div>
            </div>

            @if ($mySession)
                <div class="flex items-center gap-2 rounded-[16px] border border-[#6ED4F0]/50 bg-[#4A5CFF]/18 px-3 py-[10px]">
                    <x-icon name="bike" />
                    <p class="text-[12px] font-medium text-white/90">Motor Anda: {{ $mySession->plate_snapshot }} · Baris {{ $mySession->row->code }}</p>
                </div>
            @endif
        </div>

        {{-- Kartu zona --}}
        <div class="flex gap-3">
            @foreach ($cards as $card)
                <x-ui.zone-card :card="$card" />
            @endforeach
        </div>

        {{-- Catatan kapasitas --}}
        <div class="flex items-start gap-[10px] rounded-[20px] border border-[#6ED4F0]/35 bg-[#6ED4F0]/10 p-[14px]">
            <x-icon name="info" class="text-white" />
            <p class="flex-1 text-[12px] text-white/80">Kapasitas = 500 m² ÷ 2,5 m² per motor = {{ $total }} slot. Gerbang masuk terkunci otomatis saat penuh.</p>
        </div>
    </div>

    <x-ui.button href="{{ route('entry.scan') }}">Scan QR untuk Masuk</x-ui.button>

</x-layouts.main>