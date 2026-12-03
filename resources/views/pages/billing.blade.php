@use('App\Support\Fmt')
@php
    $methods = ['qris' => ['QRIS', '#6ED4F0'], 'cash' => ['Tunai', '#FFC74D']];
@endphp
<x-layouts.main title="Tagihan & Riwayat" active="bill">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <a href="{{ route('beranda') }}" aria-label="Kembali" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="back" /></a>
        <p class="text-[17px] font-semibold">Tagihan &amp; Riwayat</p>
        <span class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="search" /></span>
    </div>

    {{-- Sedang parkir (disegarkan otomatis) --}}
    <div data-live="billing-active">
        @if ($active)
            @php
                [$chipText, $chipColor] = [
                    'active' => ['Sedang parkir', '#FFC74D'],
                    'awaiting_payment' => ['Menunggu bayar', '#6ED4F0'],
                    'paid' => ['Lunas', '#3ddb99'],
                ][$active->status->value];
            @endphp
            <div class="flex flex-col gap-[14px] rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-[6px] rounded-full border px-[10px] py-[5px] text-[12px] font-semibold"
                        style="color: {{ $chipColor }}; background: {{ $chipColor }}29; border-color: {{ $chipColor }}8c">
                        <span class="size-[6px] rounded-full" style="background: {{ $chipColor }}"></span>{{ $chipText }}
                    </span>
                    <p class="text-[12px] font-medium text-white/60">Sejak {{ $active->entered_at->format('H.i') }} WIB</p>
                </div>

                <div class="flex items-center gap-3">
                    <span class="flex size-[44px] shrink-0 items-center justify-center rounded-[14px] border border-white/28 bg-white/12"><x-icon name="bike" /></span>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <p class="text-[17px] font-semibold">{{ $active->plate_snapshot }}</p>
                        <p class="text-[12px] text-white/60">{{ $active->zone->name }} · durasi {{ Fmt::duration($estimate['minutes']) }}</p>
                    </div>
                </div>

                @if ($pending)
                    <div class="flex flex-col gap-0.5 rounded-[20px] border border-white/20 bg-white/8 p-[14px]">
                        <p class="text-[12px] text-white/65">Tagihan terkunci · {{ $pending->invoice_no }}</p>
                        <p class="text-[34px] font-semibold">{{ Fmt::rupiah($pending->amount) }}</p>
                        <p class="text-[11px] text-white/55">Berlaku sampai {{ $pending->expires_at->format('H.i') }} WIB. Nominal tidak berubah selama tagihan berlaku.</p>
                    </div>
                    <x-ui.button href="{{ Route::has('pay.show') ? route('pay.show', $pending) : '#' }}">Lanjut Bayar</x-ui.button>
                @elseif ($active->status->value === 'active')
                    <div class="flex flex-col gap-0.5 rounded-[20px] border border-white/20 bg-white/8 p-[14px]">
                        <p class="text-[12px] text-white/65">Estimasi biaya saat ini</p>
                        <p class="text-[34px] font-semibold">{{ Fmt::rupiah($estimate['amount']) }}</p>
                        <p class="text-[11px] text-white/55">Dibulatkan ke atas per jam: jam pertama {{ Fmt::rupiah($active->tariff->first_hour_fee) }} + {{ Fmt::rupiah($active->tariff->next_hour_fee) }} per jam berikutnya.</p>
                    </div>
                    <form method="POST" action="{{ route('sessions.invoice', $active) }}">
                        @csrf
                        <x-ui.button type="submit">Bayar Sekarang</x-ui.button>
                    </form>
                @else
                    <p class="rounded-[20px] border border-white/20 bg-white/8 p-[14px] text-[13px] text-white/80">Pembayaran lunas. Tunjukkan QR keluar di gerbang.</p>
<x-ui.button href="{{ route('exit.show', $active) }}">Lihat QR Keluar</x-ui.button>
                @endif
            </div>
        @else
            <div class="flex flex-col items-center gap-3 rounded-[28px] border border-white/30 bg-white/8 p-[18px] text-center">
                <span class="flex size-[44px] items-center justify-center rounded-[14px] border border-white/28 bg-white/12"><x-icon name="parking" /></span>
                <p class="text-[16px] font-semibold">Tidak ada parkir aktif</p>
                <p class="text-[12px] text-white/65">Scan QR di gerbang masuk untuk memulai parkir.</p>
                <x-ui.button href="{{ route('entry.scan') }}">Scan QR Masuk</x-ui.button>
            </div>
        @endif
    </div>

    {{-- Ringkasan bulan ini --}}
    <div class="flex flex-col gap-[10px]">
        <div class="flex items-center justify-between">
            <p class="text-[16px] font-semibold">Ringkasan Bulan Ini</p>
            <p class="text-[12px] font-medium text-white/60">{{ now()->translatedFormat('M Y') }}</p>
        </div>
        <div class="flex gap-[10px]">
            <x-ui.stat-tile icon="parking" :value="$summary['count']" label="Kali parkir" />
            <x-ui.stat-tile icon="receipt" :value="Fmt::compact($summary['total'])" label="Total (Rp)" />
            <x-ui.stat-tile icon="clock" :value="Fmt::hours($summary['avg_hours'])" label="Rata durasi" />
        </div>
    </div>

    {{-- Filter --}}
    <div class="flex gap-2">
        @foreach ([['Semua', null], ['7 hari', 7], ['30 hari', 30]] as [$label, $value])
            <a href="{{ route('billing', array_filter(['rentang' => $value])) }}"
                class="rounded-full px-[14px] py-[9px] text-[13px] {{ $rentang === $value ? 'bg-white font-semibold text-navy' : 'border border-white/22 bg-white/8 font-medium text-white/80' }}">{{ $label }}</a>
        @endforeach
    </div>

    {{-- Riwayat --}}
    <div class="flex flex-col gap-[2px] rounded-[28px] border border-white/30 bg-white/8 p-[10px]">
        <p class="px-2 pt-[6px] text-[16px] font-semibold">Riwayat Terbaru</p>

        @forelse ($history as $s)
            @php
                $paid = $s->invoices->filter(fn ($i) => $i->status->value === 'paid')->last();
                $method = $paid ? ($methods[$paid->paid_method] ?? null) : null;
            @endphp
            @unless ($loop->first)
                <div class="h-px bg-white/14"></div>
            @endunless
            <div class="flex items-center gap-3 px-2 py-[10px]">
                <span class="flex size-[44px] shrink-0 items-center justify-center rounded-[14px] border border-[#3ddb99]/55 bg-[#3ddb99]/20"><x-icon name="receipt" /></span>
                <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                    <p class="truncate text-[14px] font-semibold">{{ $s->plate_snapshot }}</p>
                    <p class="truncate text-[12px] text-white/60">{{ $s->entered_at->translatedFormat('D, j M') }} · {{ $s->entered_at->format('H.i') }}–{{ $s->exited_at->format('H.i') }}</p>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-1">
                    <p class="text-[14px] font-semibold">{{ Fmt::rupiah($s->amount_paid) }}</p>
                    @if ($method)
                        <span class="rounded-full border px-2 py-[3px] text-[11px] font-semibold"
                            style="color: {{ $method[1] }}; background: {{ $method[1] }}29; border-color: {{ $method[1] }}80">{{ $method[0] }}</span>
                    @endif
                </div>
            </div>
        @empty
            <p class="px-2 py-6 text-center text-[13px] text-white/60">Belum ada riwayat.</p>
        @endforelse

        @if ($hasMore)
            <a href="{{ route('billing', array_filter(['rentang' => $rentang, 'limit' => $limit + 10])) }}"
                class="mx-2 my-2 rounded-[14px] border border-white/22 bg-white/8 py-[10px] text-center text-[13px] font-medium text-white/85">Muat lebih banyak</a>
        @endif

        @if ($tariff)
            <p class="px-2 pt-1 text-center text-[11px] text-white/50">Tarif maksimal harian {{ Fmt::rupiah($tariff->daily_max) }}.</p>
        @endif
    </div>

</x-layouts.main>