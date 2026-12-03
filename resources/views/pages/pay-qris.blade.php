@use('App\Support\Fmt')
@php
    $session = $invoice->session;
    $tariff = $session->tariff;
    $isOvertime = $invoice->kind === 'overtime';
    $nextHours = max(0, $invoice->billed_hours - 1);
    $diff = $invoice->amount - ($tariff->first_hour_fee + $nextHours * $tariff->next_hour_fee);
    $payConfig = [
        'qr' => $payment->qr_payload,
        'remaining' => $remaining,
        'total' => $total,
        'statusUrl' => route('payments.status', $payment),
        'checkUrl' => route('payments.check', $payment),
        'csrf' => csrf_token(),
    ];
@endphp
<x-layouts.main title="Pembayaran Parkir" active="bill">
    <div x-data="payScreen(@js($payConfig))" class="flex flex-col gap-[18px]">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <a href="{{ route('pay.show', $invoice) }}" aria-label="Kembali" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="back" /></a>
            <p class="text-[17px] font-semibold">Pembayaran Parkir</p>
            <a href="{{ route('billing') }}" aria-label="Tagihan" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="receipt" /></a>
        </div>

        <x-pay.stepper :current="2" />
        <x-pay.method-switch active="qris" :invoice="$invoice" />

        {{-- Tagihan + QR --}}
        <div class="flex flex-col gap-[14px] rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <div class="flex items-center justify-between">
                <span class="inline-flex items-center gap-[6px] rounded-full border border-[#FFC74D]/55 bg-[#FFC74D]/16 px-[10px] py-[5px] text-[12px] font-semibold text-[#FFC74D]">
                    <span class="size-[6px] rounded-full bg-[#FFC74D]"></span>{{ $isOvertime ? 'Tarif tambahan' : 'Menunggu pembayaran' }}
                </span>
                <p class="text-[12px] font-medium text-white/55">{{ $invoice->invoice_no }}</p>
            </div>

            <div class="flex items-center gap-3">
                <span class="flex size-[44px] shrink-0 items-center justify-center rounded-[14px] border border-white/25 bg-white/10"><x-icon name="bike" /></span>
                <div class="flex min-w-0 flex-col gap-0.5">
                    <p class="text-[17px] font-semibold">{{ $session->plate_snapshot }}</p>
                    <p class="text-[12px] text-white/60">Sepeda motor · {{ $session->zone->name }}</p>
                </div>
            </div>

            <div class="flex flex-col items-center">
                <div class="relative size-[231px] overflow-hidden rounded-[24px] bg-white shadow-[0_8px_30px_rgba(74,92,255,0.5)]">
                    <img x-show="qr" :src="qr" alt="Kode QRIS" class="absolute left-[14px] top-[14px] size-[203px]">
                    <img src="{{ asset('images/logo-ubsi.png') }}" alt="" class="absolute left-[95.5px] top-[95.5px] size-[40px] rounded-[10px] object-cover">
                </div>
            </div>
            <p class="text-center text-[12px] text-white/65">Scan dengan e-wallet atau m-banking yang mendukung QRIS</p>

            <div class="h-px bg-white/14"></div>

            <div class="flex flex-col items-center gap-0.5">
                <p class="text-[13px] font-medium text-white/70">Total Bayar</p>
                <p class="text-[44px] font-semibold">{{ Fmt::rupiah($invoice->amount) }}</p>
            </div>

            {{-- Timer --}}
            <div class="flex flex-col gap-[10px] rounded-[20px] border border-white/20 bg-white/8 p-[14px]">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-[10px]">
                        <x-icon name="clock" />
                        <div class="flex flex-col gap-px">
                            <p class="text-[12px] text-white/65">Selesaikan pembayaran dalam</p>
                            <p class="text-[11px] text-white/50">Berlaku sampai {{ $invoice->expires_at->format('H.i') }} WIB</p>
                        </div>
                    </div>
                    <p class="text-[26px] font-semibold" x-text="clock">--:--</p>
                </div>
                <div class="h-[6px] overflow-hidden rounded-[3px] bg-white/15">
                    <div class="h-full rounded-[3px] bg-[#FFC74D]" :style="`width: ${pct}%`" style="width: 100%"></div>
                </div>
            </div>
        </div>

        {{-- Rincian Tagihan --}}
        <div class="flex flex-col gap-1 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <p class="text-[16px] font-semibold">{{ $isOvertime ? 'Rincian Tarif Tambahan' : 'Rincian Tagihan' }}</p>
            @php
                if ($isOvertime) {
                    $rows = [
                        ['Masuk', $session->entered_at->format('H.i') . ' WIB'],
                        ['Sekarang', $invoice->issued_at->format('H.i') . ' WIB'],
                        ['Durasi', Fmt::duration($invoice->duration_minutes) . ' (dihitung ' . $invoice->billed_hours . ' jam)'],
                        ['Sudah dibayar', Fmt::rupiah($session->amount_paid)],
                        ['Tarif tambahan', Fmt::rupiah($invoice->amount)],
                    ];
                } else {
                    $rows = [
                        ['Masuk', $session->entered_at->format('H.i') . ' WIB'],
                        ['Sekarang', $invoice->issued_at->format('H.i') . ' WIB'],
                        ['Durasi', Fmt::duration($invoice->duration_minutes) . ' (dihitung ' . $invoice->billed_hours . ' jam)'],
                        ['1 jam pertama', Fmt::rupiah($tariff->first_hour_fee)],
                    ];
                    if ($nextHours > 0) {
                        $rows[] = ['Jam berikutnya (' . $nextHours . '×)', Fmt::rupiah($nextHours * $tariff->next_hour_fee)];
                    }
                    if ($diff !== 0) {
                        $rows[] = ['Penyesuaian maksimal harian', ($diff < 0 ? '− ' : '+ ') . Fmt::rupiah(abs($diff))];
                    }
                }
            @endphp
            @foreach ($rows as [$label, $value])
                <div class="flex items-center justify-between py-[7px] text-[13px]">
                    <span class="text-white/70">{{ $label }}</span>
                    <span class="font-medium">{{ $value }}</span>
                </div>
            @endforeach
            <div class="h-px bg-white/14"></div>
            <div class="flex items-center justify-between py-2 font-semibold">
                <span class="text-[15px]">Total</span>
                <span class="text-[18px]">{{ Fmt::rupiah($invoice->amount) }}</span>
            </div>
        </div>

        {{-- Cara membayar --}}
        <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <p class="text-[16px] font-semibold">Cara Membayar</p>
            @foreach ([
                'Buka e-wallet atau m-banking, lalu pilih Scan QRIS.',
                'Scan kode di atas dan konfirmasi pembayaran ' . Fmt::rupiah($invoice->amount) . '.',
                'Tunjukkan status LUNAS ke petugas di gerbang keluar. Berlaku 15 menit setelah bayar.',
            ] as $i => $step)
                <div class="flex items-start gap-3">
                    <span class="flex size-[24px] shrink-0 items-center justify-center rounded-[12px] border border-white/30 bg-white/12 text-[12px] font-semibold">{{ $i + 1 }}</span>
                    <p class="flex-1 text-[13px] text-white/80">{{ $step }}</p>
                </div>
            @endforeach
        </div>

        {{-- Aksi --}}
        <p x-show="message" x-cloak x-text="message" class="text-center text-[12px] text-[#FF9FB0]"></p>
        <x-ui.button type="button" class="disabled:opacity-60" @click="check()" ::disabled="checking">Cek Status Pembayaran</x-ui.button>
        <a :href="qr" download="{{ $invoice->invoice_no }}-qris.png"
            class="flex h-[52px] w-full items-center justify-center rounded-[16px] border border-white/28 bg-white/10 text-[15px] font-medium">Simpan QR ke Galeri</a>

        {{-- Panel uji (hanya lokal) --}}
        @if (app()->isLocal())
            <form method="POST" action="{{ route('dev.payments.simulate', $payment) }}"
                class="flex flex-col gap-2 rounded-[20px] border border-[#FBBF24]/40 bg-[#FBBF24]/10 p-[14px]">
                @csrf
                <p class="text-[12px] font-semibold text-[#FBBF24]">Mode pengembangan · gateway simulasi</p>
                <button name="mode" value="webhook" class="rounded-[12px] border border-white/25 bg-white/10 py-[10px] text-[13px] font-medium">Simulasikan bayar (webhook masuk)</button>
                <button name="mode" value="silent" class="rounded-[12px] border border-white/25 bg-white/10 py-[10px] text-[13px] font-medium">Simulasikan bayar tanpa webhook</button>
            </form>
        @endif

        <p class="text-center text-[12px] text-white/55">Butuh bantuan? Hubungi petugas di gerbang parkir.</p>
    </div>
</x-layouts.main>