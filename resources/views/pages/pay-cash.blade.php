@use('App\Support\Fmt')
@php
    $session = $invoice->session;
    $payConfig = [
        'qr' => 'UBSI-CASH|' . $payment->trx_no . '|' . $payment->cash_code,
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
        <x-pay.method-switch active="cash" :invoice="$invoice" />

        {{-- Kode Bayar Tunai --}}
        <div class="flex flex-col gap-[14px] rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <div class="flex items-center justify-between">
                <span class="inline-flex items-center gap-[6px] rounded-full border border-[#FFC74D]/55 bg-[#FFC74D]/16 px-[10px] py-[5px] text-[12px] font-semibold text-[#FFC74D]">
                    <span class="size-[6px] rounded-full bg-[#FFC74D]"></span>Menunggu di loket
                </span>
                <p class="text-[12px] font-medium text-white/55">{{ $invoice->invoice_no }}</p>
            </div>

            <div class="flex items-center gap-3">
                <span class="flex size-[44px] shrink-0 items-center justify-center rounded-[14px] border border-white/28 bg-white/12"><x-icon name="bike" /></span>
                <div class="flex min-w-0 flex-col gap-0.5">
                    <p class="text-[17px] font-semibold">{{ $session->plate_snapshot }}</p>
                    <p class="text-[12px] text-white/60">Sepeda motor · {{ $session->zone->name }}</p>
                </div>
            </div>

            <div class="flex flex-col items-center">
                <div class="relative size-[231px] overflow-hidden rounded-[24px] bg-white shadow-[0_8px_30px_rgba(255,199,77,0.4)]">
                    <img x-show="qr" :src="qr" alt="QR kode bayar tunai" class="absolute left-[14px] top-[14px] size-[203px]">
                    <img src="{{ asset('images/logo-ubsi.png') }}" alt="" class="absolute left-[95.5px] top-[95.5px] size-[40px] rounded-[10px] object-cover">
                </div>
            </div>
            <p class="text-center text-[12px] text-white/65">Tunjukkan QR ini ke petugas di loket keluar</p>

            <div class="flex flex-col items-center gap-2">
                <p class="text-[12px] text-white/65">Atau sebutkan kode bayar</p>
                <div class="flex gap-2">
                    @foreach (str_split($payment->cash_code) as $digit)
                        <span class="flex h-[52px] w-[42px] items-center justify-center rounded-[14px] border border-white/28 bg-white/10 text-[24px] font-semibold">{{ $digit }}</span>
                    @endforeach
                </div>
            </div>

            <div class="h-px bg-white/14"></div>

            <div class="flex flex-col items-center gap-0.5">
                <p class="text-[13px] font-medium text-white/70">Total Bayar Tunai</p>
                <p class="text-[44px] font-semibold">{{ Fmt::rupiah($invoice->amount) }}</p>
                <p class="text-center text-[12px] text-white/60">Siapkan uang pas atau minta kembalian ke petugas.</p>
            </div>

            {{-- Timer --}}
            <div class="flex flex-col gap-[10px] rounded-[20px] border border-white/20 bg-white/8 p-[14px]">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-[10px]">
                        <x-icon name="clock" />
                        <div class="flex flex-col gap-px">
                            <p class="text-[12px] text-white/65">Tunjukkan kode dalam</p>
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

        {{-- Loket Pembayaran --}}
        <div class="flex flex-col gap-2 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <div class="flex items-center justify-between">
                <p class="text-[16px] font-semibold">Loket Pembayaran</p>
                <a href="{{ route('map') }}" class="flex items-center gap-[6px] rounded-full border border-white/30 bg-white/14 px-3 py-[6px] text-[12px] font-semibold">
                    <x-icon name="pin" style="width:14px;height:14px" />Lihat di Peta
                </a>
            </div>
            @foreach ([
                ['pin', 'Loket Keluar', $place],
                ['clock', 'Jam layanan', $service],
                ['users', 'Antrean saat ini', $queueText],
            ] as [$icon, $label, $value])
                @unless ($loop->first)
                    <div class="h-px bg-white/14"></div>
                @endunless
                <div class="flex items-center gap-3 py-[6px]">
                    <span class="flex size-[40px] shrink-0 items-center justify-center rounded-[12px] border border-white/28 bg-white/12"><x-icon :name="$icon" /></span>
                    <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                        <p class="text-[12px] text-white/60">{{ $label }}</p>
                        <p class="text-[14px] font-medium">{{ $value }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Cara membayar tunai --}}
        <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <p class="text-[16px] font-semibold">Cara Membayar Tunai</p>
            @foreach ([
                'Bawa kendaraan ke loket keluar, lalu tunjukkan kode atau QR di atas.',
                'Bayar ' . Fmt::rupiah($invoice->amount) . ' secara tunai. Petugas mengonfirmasi dan memberi struk.',
                'Status berubah LUNAS dan gerbang terbuka. Keluar dalam 15 menit.',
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
        <x-ui.button variant="social" href="{{ route('pay.show', $invoice) }}">Ganti Metode Pembayaran</x-ui.button>

        {{-- Panel uji (hanya lokal) --}}
        @if (app()->isLocal())
            <form method="POST" action="{{ route('dev.payments.simulate', $payment) }}"
                class="flex flex-col gap-2 rounded-[20px] border border-[#FBBF24]/40 bg-[#FBBF24]/10 p-[14px]">
                @csrf
                <p class="text-[12px] font-semibold text-[#FBBF24]">Mode pengembangan</p>
                <button class="rounded-[12px] border border-white/25 bg-white/10 py-[10px] text-[13px] font-medium">Simulasikan konfirmasi petugas</button>
            </form>
        @endif

        <p class="text-center text-[12px] text-white/55">Butuh bantuan? Hubungi petugas di gerbang parkir.</p>
    </div>
</x-layouts.main>