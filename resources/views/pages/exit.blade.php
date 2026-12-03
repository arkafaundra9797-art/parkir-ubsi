@use('App\Support\Fmt')
@php
    $status = $session->status->value;
    $isCash = $payment && $payment->method->value === 'cash';
    $methodLabel = $payment ? ($isCash ? 'Tunai' : 'QRIS') : '-';
    $entryLabel = ['qr' => 'scan QR', 'manual_code' => 'kode manual', 'staff' => 'petugas'][$session->entry_method] ?? $session->entry_method;
    $minutes = (int) floor($session->entered_at->diffInSeconds($endTime, true) / 60);
    $exited = $status === 'exited';

    $config = [
        'qr' => $token,
        'remaining' => $remaining,
        'total' => $total,
        'statusUrl' => route('exit.status', $session),
        'checkUrl' => '',
        'csrf' => csrf_token(),
    ];
@endphp
<x-layouts.main title="Keluar Parkir" active="bill">
    <div x-data="payScreen(@js($config))" class="flex flex-col gap-[18px]">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <a href="{{ route('billing') }}" aria-label="Kembali" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="back" /></a>
            <p class="text-[17px] font-semibold">Keluar Parkir</p>
            <a href="{{ route('billing') }}" aria-label="Tagihan" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="receipt" /></a>
        </div>

        <x-pay.stepper :current="3" />

        {{-- Sukses --}}
        <div class="flex flex-col items-center gap-2">
            <div class="flex size-[104px] items-center justify-center">
                <div class="flex size-[76px] items-center justify-center rounded-full border-2 border-[#3ddb99]/70 bg-[#3ddb99]/15 text-[#3ddb99] shadow-[0_0_32px_rgba(61,219,153,0.45)]">
                    <x-icon name="check" style="width:36px;height:36px" />
                </div>
            </div>
            <p class="text-[26px] font-semibold">{{ $exited ? 'Keluar Berhasil' : 'Pembayaran Berhasil' }}</p>
            @if ($payment)
                <p class="text-center text-[13px] text-white/65">{{ Fmt::rupiah($session->amount_paid) }} dibayar via {{ $methodLabel }} · {{ $payment->paid_at->format('H.i') }} WIB</p>
            @endif
        </div>

        {{-- Tiket keluar --}}
        <div class="flex flex-col gap-[14px] rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <div class="flex items-center justify-between">
                <span class="inline-flex items-center gap-[6px] rounded-full border border-[#3ddb99]/55 bg-[#3ddb99]/16 px-[10px] py-[5px] text-[12px] font-semibold text-[#3ddb99]">
                    <span class="size-[6px] rounded-full bg-[#3ddb99]"></span>{{ $exited ? 'Selesai' : 'Lunas' }}
                </span>
                <p class="text-[12px] font-medium text-white/55">{{ $payment?->trx_no ?? $session->ticket_no }}</p>
            </div>

            <div class="flex items-center gap-3">
                <span class="flex size-[44px] shrink-0 items-center justify-center rounded-[14px] border border-white/25 bg-white/10"><x-icon name="bike" /></span>
                <div class="flex min-w-0 flex-col gap-0.5">
                    <p class="text-[17px] font-semibold">{{ $session->plate_snapshot }}</p>
                    <p class="text-[12px] text-white/60">Sepeda motor · {{ $session->zone->name }}</p>
                </div>
            </div>

            @if ($expired)
                {{-- QR kedaluwarsa (EXIT-08) --}}
                <div class="flex flex-col items-center gap-3 rounded-[20px] border border-[#FFC74D]/40 bg-[#FFC74D]/10 p-[14px] text-center">
                    <p class="text-[16px] font-semibold text-[#FFC74D]">QR keluar kedaluwarsa</p>
                    <p class="text-[12px] text-white/75">Batas keluar {{ $session->exit_deadline_at->format('H.i') }} WIB sudah lewat. Tarif dihitung ulang sesuai durasi parkir terbaru.</p>
                    <form method="POST" action="{{ route('exit.renew', $session) }}" class="w-full">
                        @csrf
                        <x-ui.button type="submit">Perbarui QR Keluar</x-ui.button>
                    </form>
                </div>
            @elseif ($token)
                <div class="flex flex-col items-center">
                    <div class="relative size-[231px] overflow-hidden rounded-[24px] bg-white shadow-[0_8px_30px_rgba(61,219,153,0.4)]">
                        <img x-show="qr" :src="qr" alt="QR keluar" class="absolute left-[14px] top-[14px] size-[203px]">
                        <img src="{{ asset('images/logo-ubsi.png') }}" alt="" class="absolute left-[95.5px] top-[95.5px] size-[40px] rounded-[10px] object-cover">
                    </div>
                </div>
                <p class="text-center text-[12px] text-white/65">Tunjukkan QR ini ke scanner di gerbang keluar</p>

                <div class="h-px bg-white/14"></div>

                <div class="flex flex-col gap-[10px] rounded-[20px] border border-white/20 bg-white/8 p-[14px]">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-[10px]">
                            <x-icon name="clock" />
                            <div class="flex flex-col gap-px">
                                <p class="text-[12px] text-white/65">Keluar gerbang dalam</p>
                                <p class="text-[11px] text-white/50">Berlaku sampai {{ $session->exit_deadline_at->format('H.i') }} WIB</p>
                            </div>
                        </div>
                        <p class="text-[26px] font-semibold" x-text="clock">--:--</p>
                    </div>
                    <div class="h-[6px] overflow-hidden rounded-[3px] bg-white/15">
                        <div class="h-full rounded-[3px] bg-[#3ddb99]" :style="`width: ${pct}%`" style="width: 100%"></div>
                    </div>
                </div>
                <p class="text-[11px] text-white/55">Melewati batas waktu, tarif tambahan dihitung sesuai jam berjalan.</p>
            @endif
        </div>

        {{-- Setelah Anda Keluar (prakiraan) --}}
        @if ($status === 'paid')
            @php $zoneShort = \Illuminate\Support\Str::of($session->zone->name)->replaceFirst('Blok ', '')->before(' (')->lower(); @endphp
            <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
                <p class="text-[16px] font-semibold">Setelah Anda Keluar</p>
                <div class="flex gap-[10px]">
                    @foreach ([
                        ['Slot ' . $zoneShort . ' kosong', $forecast['free'], $forecast['free'] + 1],
                        ['Motor di dalam', $forecast['inside'], max(0, $forecast['inside'] - 1)],
                    ] as [$label, $before, $after])
                        <div class="flex min-w-0 flex-1 flex-col gap-[6px] rounded-[20px] border border-white/22 bg-white/10 p-[14px]">
                            <p class="text-[12px] text-white/65">{{ $label }}</p>
                            <div class="flex items-center gap-2">
                                <span class="text-[22px] font-medium text-white/60">{{ $before }}</span>
                                <span class="text-[18px] text-white/60">→</span>
                                <span class="text-[26px] font-semibold text-[#3ddb99]">{{ $after }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="text-[11px] text-white/55">Slot Anda otomatis dibebaskan setelah QR terbaca di gerbang keluar.</p>
            </div>
        @endif

        {{-- Ringkasan Parkir --}}
        <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <p class="text-[16px] font-semibold">Ringkasan Parkir</p>

            @php
                $events = [
                    ['Masuk · ' . $session->entered_at->format('H.i') . ' WIB', 'Gerbang masuk, ' . $entryLabel],
                    ['Bayar · ' . ($session->paid_at ? $session->paid_at->format('H.i') : '-') . ' WIB', $methodLabel . ' · ' . Fmt::rupiah($session->amount_paid)],
                    $exited
                        ? ['Keluar · ' . $session->exited_at->format('H.i') . ' WIB', 'Gerbang keluar']
                        : ['Keluar · sebelum ' . $session->exit_deadline_at->format('H.i') . ' WIB', 'Gerbang keluar, tunjukkan QR di atas'],
                ];
            @endphp
            <div class="flex flex-col">
                @foreach ($events as $i => [$title, $sub])
                    <div class="flex items-start gap-3">
                        <div class="flex w-[14px] shrink-0 flex-col items-center">
                            <span class="size-[14px] rounded-full {{ $i < 2 || $exited ? 'bg-[#3ddb99]' : 'bg-white' }}"></span>
                            @unless ($loop->last)
                                <span class="h-[30px] w-[2px] bg-[#3ddb99]/60"></span>
                            @endunless
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                            <p class="text-[14px] font-semibold">{{ $title }}</p>
                            <p class="text-[12px] text-white/60">{{ $sub }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="h-px bg-white/14"></div>
            @foreach ([
                ['Durasi parkir', Fmt::duration($minutes)],
                ['Total dibayar', Fmt::rupiah($session->amount_paid)],
                ['Metode', $methodLabel],
            ] as [$label, $value])
                <div class="flex items-center justify-between py-1 text-[13px]">
                    <span class="text-white/70">{{ $label }}</span>
                    <span class="font-medium">{{ $value }}</span>
                </div>
            @endforeach
        </div>

        @if ($token)
    <x-ui.button href="{{ route('entry.scan') }}">Scan QR Gerbang Keluar</x-ui.button>
    <x-ui.button variant="social" href="{{ route('beranda') }}">Kembali ke Beranda</x-ui.button>
@else
    <x-ui.button href="{{ route('beranda') }}">Kembali ke Beranda</x-ui.button>
@endif
        <x-ui.button variant="social" href="{{ Route::has('receipt.pdf') ? route('receipt.pdf', $session) : '#' }}">Unduh Struk (PDF)</x-ui.button>

        {{-- Panel uji (hanya lokal) --}}
        @if (app()->isLocal() && $token)
            <div class="flex flex-col gap-2 rounded-[20px] border border-[#FBBF24]/40 bg-[#FBBF24]/10 p-[14px]">
                <p class="text-[12px] font-semibold text-[#FBBF24]">Mode pengembangan</p>
                <form method="POST" action="{{ route('dev.exit.scan', $session) }}">
                    @csrf
                    <button class="w-full rounded-[12px] border border-white/25 bg-white/10 py-[10px] text-[13px] font-medium">Simulasikan scan di gerbang keluar</button>
                </form>
                <p class="text-[11px] text-white/65">Atau salin isi QR ini ke halaman petugas (/staff/exit):</p>
                <textarea readonly rows="3" class="w-full rounded-[12px] border border-white/25 bg-white/10 p-2 text-[11px] text-white/80" onclick="this.select()">{{ $token }}</textarea>
            </div>
        @endif

        <p class="text-center text-[12px] text-white/55">Terima kasih telah parkir di UBSI Slipi. Hati-hati di jalan!</p>
    </div>
</x-layouts.main>