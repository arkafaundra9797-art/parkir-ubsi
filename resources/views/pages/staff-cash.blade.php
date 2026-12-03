@use('App\Support\Fmt')
<x-layouts.staff title="Konfirmasi Tunai" active="cash">
    <div x-data="staffScan(@js(['mode' => 'cash', 'url' => route('staff.cash'), 'csrf' => csrf_token()]))"
        class="grid gap-5 md:grid-cols-2">

        {{-- Cari dan konfirmasi --}}
        <div class="flex flex-col gap-4">
            <form method="GET" action="{{ route('staff.cash') }}" class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-5">
                <p class="text-[18px] font-semibold">Kode Bayar Tunai</p>

                <div class="relative aspect-video w-full overflow-hidden rounded-[20px] border border-white/20 bg-[#050A29]/50" x-show="camera === 'on'" x-cloak>
                    <video x-ref="video" playsinline muted class="absolute inset-0 size-full object-cover"></video>
                </div>

                <div class="flex gap-2">
                    <input x-ref="field" name="code" value="{{ $code }}" inputmode="numeric" maxlength="6" placeholder="000000" autocomplete="off" autofocus
                        class="h-[56px] min-w-0 flex-1 rounded-[16px] border border-white/22 bg-white/12 text-center text-[26px] font-semibold tracking-[8px] outline-none placeholder:text-white/30">
                    <button class="h-[56px] shrink-0 rounded-[16px] bg-white px-6 text-[15px] font-semibold text-navy">Cari</button>
                </div>
                <p class="text-[12px] text-white/55">Ketik kode 6 digit, atau arahkan kamera ke QR di HP pengguna.</p>
            </form>

            @if ($notFound)
                <p class="rounded-[20px] border border-[#FF6B7A]/50 bg-[#FF6B7A]/15 px-4 py-4 text-center text-[16px] font-semibold text-[#FF9FB0]">Kode tidak ditemukan atau sudah tidak berlaku.</p>
            @endif

            @if ($payment)
                @php
                    $invoice = $payment->invoice;
                    $session = $invoice->session;
                @endphp
                <div class="flex flex-col gap-4 rounded-[28px] border border-[#FFC74D]/50 bg-white/8 p-5">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-[6px] rounded-full border border-[#FFC74D]/55 bg-[#FFC74D]/16 px-3 py-1 text-[12px] font-semibold text-[#FFC74D]">
                            <span class="size-[6px] rounded-full bg-[#FFC74D]"></span>Menunggu di loket
                        </span>
                        <p class="text-[12px] font-medium text-white/55">{{ $invoice->invoice_no }}</p>
                    </div>
                    <div>
                        <p class="text-[30px] font-semibold leading-tight">{{ $session->plate_snapshot }}</p>
                        <p class="text-[13px] text-white/60">{{ $session->zone->name }} · durasi {{ Fmt::duration($invoice->duration_minutes) }}</p>
                    </div>
                    <div class="flex flex-col items-center gap-0.5 rounded-[20px] bg-white/8 py-4">
                        <p class="text-[13px] text-white/70">Terima tunai</p>
                        <p class="text-[48px] font-bold leading-none">{{ Fmt::rupiah($invoice->amount) }}</p>
                        <p class="mt-1 text-[12px] text-white/55">Berlaku sampai {{ $invoice->expires_at->format('H.i') }} WIB</p>
                    </div>
                    <form method="POST" action="{{ route('staff.cash.confirm', $payment) }}">
                        @csrf
                        <button class="flex h-[64px] w-full items-center justify-center rounded-[18px] bg-[#3ddb99] text-[18px] font-bold text-[#04231a]">Konfirmasi Lunas</button>
                    </form>
                </div>
            @endif
        </div>

        {{-- Antrean (diperbarui otomatis tiap 15 detik) --}}
        <div data-live="cash-queue" class="flex flex-col gap-2 rounded-[28px] border border-white/30 bg-white/8 p-5">
            <div class="flex items-center justify-between">
                <p class="text-[18px] font-semibold">Antrean Tunai</p>
                <span class="rounded-full bg-white/15 px-3 py-1 text-[13px] font-semibold">{{ $queue->count() }}</span>
            </div>

            @forelse ($queue as $p)
                <a href="{{ route('staff.cash', ['code' => $p->cash_code]) }}"
                    class="flex min-h-[64px] items-center gap-3 rounded-[18px] border border-white/20 bg-white/8 px-4 py-2">
                    <span class="text-[22px] font-semibold tracking-[3px]">{{ $p->cash_code }}</span>
                    <span class="flex min-w-0 flex-1 flex-col">
                        <span class="truncate text-[14px] font-semibold">{{ $p->invoice->session->plate_snapshot }}</span>
                        <span class="text-[12px] text-white/55">sampai {{ $p->expires_at->format('H.i') }} WIB</span>
                    </span>
                    <span class="shrink-0 text-[15px] font-semibold">{{ Fmt::rupiah($p->amount) }}</span>
                </a>
            @empty
                <p class="py-8 text-center text-[13px] text-white/55">Tidak ada antrean tunai.</p>
            @endforelse
        </div>
    </div>
</x-layouts.staff>