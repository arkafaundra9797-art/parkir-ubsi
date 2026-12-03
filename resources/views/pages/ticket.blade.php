@use('App\Support\Fmt')
@use('Illuminate\Support\Str')
@php
    $statusLabel = [
        'active' => 'Parkir aktif', 'awaiting_payment' => 'Menunggu pembayaran', 'paid' => 'Lunas',
        'exited' => 'Selesai', 'void' => 'Dibatalkan',
    ][$ticket->status->value];
    $methodLabel = ['qr' => 'Scan QR', 'manual_code' => 'Kode manual', 'staff' => 'Petugas'][$ticket->entry_method] ?? $ticket->entry_method;
    $zoneShort = Str::of($ticket->zone->name)->replaceFirst('Blok ', '')->before(' (')->lower();
    $rows = [
        ['Zona', $ticket->zone->name],
        ['Baris parkir', $ticket->row->code],
        ['Gerbang masuk', Str::replaceFirst('Masuk ', '', $ticket->entryGate->name) . ' · ' . $methodLabel],
        ['Jam masuk', $ticket->entered_at->format('H.i') . ' WIB'],
        ['Tarif berjalan', Fmt::rupiah($ticket->tariff->first_hour_fee) . ' jam pertama'],
    ];
@endphp
<x-layouts.main title="Parkir Aktif" active="scan">

    <div class="flex items-center justify-between">
        <a href="{{ route('beranda') }}" aria-label="Kembali" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="back" /></a>
        <p class="text-[17px] font-semibold">Parkir Aktif</p>
        <span class="size-[46px]"></span>
    </div>

    {{-- Sukses --}}
    <div class="flex flex-col items-center gap-2">
        <div class="flex size-[104px] items-center justify-center">
            <div class="flex size-[76px] items-center justify-center rounded-full border-2 border-[#3ddb99]/70 bg-[#3ddb99]/15 text-[#3ddb99] shadow-[0_0_32px_rgba(61,219,153,0.45)]">
                <x-icon name="check" style="width:36px;height:36px" />
            </div>
        </div>
        <p class="text-[26px] font-semibold">Masuk Berhasil</p>
        <p class="text-[13px] text-white/65">Selamat datang di UBSI Slipi · {{ $ticket->entered_at->format('H.i') }} WIB</p>
    </div>

    {{-- Tiket --}}
    <div class="flex flex-col gap-[14px] rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
        <div class="flex items-center justify-between">
            <span class="inline-flex items-center gap-[6px] rounded-full border border-[#3ddb99]/55 bg-[#3ddb99]/16 px-[10px] py-[5px] text-[12px] font-semibold text-[#3ddb99]">
                <span class="size-[6px] rounded-full bg-[#3ddb99]"></span>{{ $statusLabel }}
            </span>
            <p class="text-[12px] font-medium text-white/55">{{ $ticket->ticket_no }}</p>
        </div>

        <div class="flex items-center gap-3">
            <span class="flex size-[44px] shrink-0 items-center justify-center rounded-[14px] border border-white/28 bg-white/12"><x-icon name="bike" /></span>
            <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                <p class="text-[17px] font-semibold">{{ $ticket->plate_snapshot }}</p>
                <p class="text-[12px] text-white/60">Sepeda motor</p>
            </div>
            @if ($ticket->vehicle->verification_status->value !== 'verified')
                <span class="rounded-full border border-[#FBBF24]/55 bg-[#FBBF24]/16 px-[10px] py-[5px] text-[11px] font-semibold text-[#FBBF24]">Menunggu verifikasi</span>
            @endif
        </div>

        <div class="h-px bg-white/14"></div>

        @foreach ($rows as [$label, $value])
            <div class="flex items-center justify-between py-[3px] text-[13px]">
                <span class="text-white/70">{{ $label }}</span>
                <span class="font-medium">{{ $value }}</span>
            </div>
        @endforeach
    </div>

    {{-- Setelah masuk --}}
    @if ($meta)
        <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <p class="text-[16px] font-semibold">Setelah Anda Masuk</p>
            <div class="flex gap-[10px]">
                @foreach ([
                    ['Slot ' . $zoneShort . ' kosong', $meta['slots_before'], $meta['slots_after']],
                    ['Motor di dalam', $meta['inside_before'], $meta['inside_after']],
                ] as [$label, $before, $after])
                    <div class="flex min-w-0 flex-1 flex-col gap-[6px] rounded-[20px] border border-white/22 bg-white/10 p-[14px]">
                        <p class="text-[12px] text-white/65">{{ $label }}</p>
                        <div class="flex items-center gap-2">
                            <span class="text-[22px] font-medium text-white/60">{{ $before }}</span>
                            <span class="text-[18px] text-white/60">→</span>
                            <span class="text-[26px] font-semibold">{{ $after }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="text-[11px] text-white/55">Tagihan berjalan bisa dicek kapan saja dari beranda atau tab Tagihan.</p>
        </div>
    @endif

    <x-ui.button href="{{ route('beranda') }}">Ke Beranda</x-ui.button>
    <x-ui.button variant="social" href="{{ route('map') }}">Lihat Peta Parkir</x-ui.button>

</x-layouts.main>