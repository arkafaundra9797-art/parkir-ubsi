@use('App\Support\Fmt')
@php
    $words = explode(' ', trim($user->name));
    $initials = collect($words)->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $main = $availability['main'];
    $dosenCap = $mapZones->first()['capacity'] ?? 0;
    $gc = $gateOpen ? '#3ddb99' : '#FF6B7A';
@endphp
<x-layouts.main title="Beranda" active="home">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('profile') }}" aria-label="Profil" class="flex size-[46px] items-center justify-center rounded-full border-[1.5px] border-white/60 bg-gradient-to-r from-[#6ed4f0] to-[#4a5cff] text-[15px] font-semibold">{{ $initials }}</a>
            <div class="flex flex-col gap-0.5">
                <p class="text-[17px] font-semibold">Halo, {{ $words[0] }}</p>
                <p class="text-[12px] text-white/65">{{ ucfirst($user->role->value) }} · UBSI Slipi</p>
            </div>
        </div>
        <div class="flex gap-[10px]">
            <a href="#" aria-label="Cari" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="search" /></a>
            <x-notif.bell />
        </div>
    </div>

    {{-- Ketersediaan (diperbarui otomatis tiap 15 detik) --}}
    <div data-live="availability" class="flex flex-col gap-[18px]">
        <div class="flex flex-col gap-[10px]">
            <div class="flex items-center justify-between">
                <p class="text-[14px] font-medium text-white/75">Tersedia · {{ $main['name'] }}</p>
                <x-ui.chip-status :status="$main['status']" />
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-[64px] font-semibold leading-none">{{ $main['free'] }}</span>
                <span class="text-[18px] font-medium text-white/60">dari {{ $main['capacity'] }} slot</span>
            </div>
            <div class="h-[6px] overflow-hidden rounded-[3px] bg-white/15">
                <div class="h-full rounded-[3px]" style="width: {{ $main['pct'] }}%; background: {{ $main['status']->color() }}"></div>
            </div>
            <div class="flex items-center justify-between text-[12px]">
                <span class="font-medium text-white/80">{{ $main['free'] }} kosong</span>
                <span class="text-white/55">{{ $main['occupied'] }} terisi · diperbarui {{ $availability['updated_at']->format('H.i') }}</span>
            </div>
        </div>

        <div class="flex gap-3">
            @foreach ($availability['others'] as $card)
                <x-ui.zone-card :card="$card" />
            @endforeach
        </div>
    </div>

    {{-- Aksi cepat --}}
    <div class="flex items-start justify-between">
        <x-ui.action-round icon="qr" label="Scan QR Masuk" primary :href="route('entry.scan')" />
        <x-ui.action-round icon="receipt" label="Cek Tagihan" :href="route('billing')" />
        <x-ui.action-round icon="tag" label="Tarif" :href="route('tariff')" />
    </div>

    {{-- Aktivitas hari ini --}}
    <div data-live="activity" class="flex flex-col gap-[10px]">
        <div class="flex items-center justify-between">
            <p class="text-[16px] font-semibold">Aktivitas Motor Hari Ini</p>
            <p class="text-[12px] font-medium text-white/60">Realtime</p>
        </div>
        <div class="flex gap-[10px]">
            <x-ui.stat-tile icon="in" :value="$activity['masuk']" label="Masuk" />
            <x-ui.stat-tile icon="out" :value="$activity['keluar']" label="Keluar" />
            <x-ui.stat-tile icon="parking" :value="$activity['dalam']" label="Di dalam" />
        </div>
        <p class="text-[11px] text-white/55">Di dalam = Masuk − Keluar. Kapasitas maksimal {{ $availability['total']['capacity'] }} motor; input masuk otomatis terkunci saat penuh.</p>
    </div>

    {{-- Pengumuman --}}
    @if ($announcements->isNotEmpty())
        <div class="flex flex-col gap-[14px] rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <p class="text-[16px] font-semibold">Pengumuman</p>
            @foreach ($announcements as $a)
                <div class="flex items-start gap-[10px]">
                    <span class="mt-[5px] size-2 shrink-0 rounded-full" style="background: {{ $a->dotColor() }}"></span>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <p class="text-[13px] font-medium text-white/95">{{ $a->title }}</p>
                        <p class="text-[12px] text-white/60">{{ $a->body }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Peta Parkir mini --}}
    <a href="{{ route('map') }}" data-live="map" class="flex flex-col gap-[14px] rounded-[28px] border border-white/30 bg-white/8 p-4">
        <div class="flex items-center justify-between">
            <div class="flex flex-col gap-0.5">
                <p class="text-[16px] font-semibold">Peta Parkir</p>
                <p class="text-[12px] text-white/60">UBSI Slipi · ±500 m²</p>
            </div>
            <div class="flex items-center gap-3 text-[11px] font-medium text-white/75">
                <span class="flex items-center gap-[6px]"><span class="size-[10px] rounded-[3px] bg-[#3ddb99]"></span>Kosong</span>
                <span class="flex items-center gap-[6px]"><span class="size-[10px] rounded-[3px] bg-[#FF6B7A]/55"></span>Terisi</span>
            </div>
        </div>

        <div class="flex flex-col gap-3 rounded-[20px] border border-white/14 bg-[#050A29]/45 p-[10px]">
            <div class="flex h-[26px] items-center justify-center rounded-[10px] border border-white/20 bg-white/14 text-[10px] font-semibold text-white/75">LOBI KAMPUS</div>

            @foreach ($mapZones as $zone)
                <div class="flex flex-col gap-2">
                    <div class="flex items-center justify-between text-[10px]">
                        <span class="font-semibold text-white/85">{{ mb_strtoupper($zone['name']) }}</span>
                        <span class="font-medium text-white/55">{{ $zone['capacity'] }} slot · {{ $zone['free'] }} kosong</span>
                    </div>
                    @foreach ($zone['groups'] as $group)
                        <div class="flex flex-col gap-[2px]">
                            @foreach ($group as $row)
                                <div class="flex gap-[2px]">
                                    @foreach ($row['cells'] as $filled)
                                        <span class="h-[18px] min-w-0 flex-1 rounded-[3px] {{ $filled ? 'bg-[#FF6B7A]/55' : 'bg-[#3ddb99]' }}"></span>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endforeach

            <div class="flex items-center justify-between">
                <span class="rounded-full border border-[#3ddb99]/50 bg-[#3ddb99]/18 px-[10px] py-[5px] text-[10px] font-semibold">↓ MASUK · Scan QR</span>
                <span class="rounded-full border border-[#FF6B7A]/50 bg-[#FF6B7A]/18 px-[10px] py-[5px] text-[10px] font-semibold">KELUAR ↑</span>
            </div>
        </div>

        <p class="text-[11px] text-white/55">Kapasitas: 500 m² ÷ 2,5 m² per motor = {{ $availability['total']['capacity'] }} slot. Blok dosen {{ $dosenCap }} slot (1 baris × 15 m), sisanya {{ $availability['total']['capacity'] - $dosenCap }} slot untuk mahasiswa.</p>
    </a>

    {{-- Tarif Berlaku --}}
    <a href="{{ route('tariff') }}" class="flex flex-col gap-[6px] rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
        <div class="flex items-center justify-between">
            <p class="text-[16px] font-semibold">Tarif Berlaku</p>
            <p class="text-[12px] font-medium text-white/60">Sepeda motor</p>
        </div>
        @if ($tariff)
            @php
                $rows = [
                    ['1 jam pertama', Fmt::rupiah($tariff->first_hour_fee)],
                    ['Jam berikutnya', '+ ' . Fmt::rupiah($tariff->next_hour_fee) . ' / jam'],
                    ['Maksimal per hari', Fmt::rupiah($tariff->daily_max)],
                ];
                if ($tariff->free_minutes > 0) {
                    array_unshift($rows, ['Gratis', $tariff->free_minutes . ' menit pertama']);
                }
            @endphp
            @foreach ($rows as [$label, $value])
                @unless ($loop->first)
                    <div class="h-px bg-white/14"></div>
                @endunless
                <div class="flex items-center justify-between py-[10px]">
                    <span class="text-[14px] text-white/80">{{ $label }}</span>
                    <span class="text-[15px] font-semibold">{{ $value }}</span>
                </div>
            @endforeach
            <p class="text-[11px] text-white/55">Tarif dibulatkan ke atas per jam.</p>
        @else
            <p class="py-[10px] text-[13px] text-white/60">Tarif belum ditetapkan.</p>
        @endif
    </a>

    {{-- Jam Operasional --}}
    <a href="{{ route('tariff') }}" data-live="hours" class="flex flex-col gap-[6px] rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
        <div class="flex items-center justify-between">
            <p class="text-[16px] font-semibold">Jam Operasional</p>
            <span class="rounded-full border px-[10px] py-[5px] text-[12px] font-semibold"
                style="color: {{ $gc }}; background: {{ $gc }}29; border-color: {{ $gc }}8c">{{ $gateOpen ? 'Gerbang buka' : 'Gerbang tutup' }}</span>
        </div>
        @foreach ($hours as $h)
            <div class="flex items-center justify-between {{ $h['today'] ? 'rounded-[14px] bg-white/10 px-3 py-[10px] font-semibold' : 'py-[10px]' }}">
                <span class="text-[14px] {{ $h['today'] ? '' : 'text-white/80' }}">{{ $h['label'] }}@if ($h['today']) · hari ini @endif</span>
                <span class="text-[15px] font-semibold {{ $h['closed'] && ! $h['today'] ? 'text-white/60' : '' }}">{{ $h['time'] }}</span>
            </div>
        @endforeach
    </a>

</x-layouts.main>