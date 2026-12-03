@use('App\Support\Fmt')
@php $status = $invoice->status->value; @endphp
<x-layouts.main title="Pilih Metode Bayar" active="bill">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <a href="{{ route('billing') }}" aria-label="Kembali" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="back" /></a>
        <p class="text-[17px] font-semibold">Pilih Metode Bayar</p>
        <a href="{{ route('billing') }}" aria-label="Tagihan" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="receipt" /></a>
    </div>

    <x-pay.stepper :current="2" />

    @if ($status === 'pending')
        {{-- Tagihan --}}
        <div class="flex flex-col gap-[14px] rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <div class="flex items-center justify-between">
                <span class="inline-flex items-center gap-[6px] rounded-full border border-[#FFC74D]/55 bg-[#FFC74D]/16 px-[10px] py-[5px] text-[12px] font-semibold text-[#FFC74D]">
                    <span class="size-[6px] rounded-full bg-[#FFC74D]"></span>{{ $invoice->kind === 'overtime' ? 'Tarif tambahan' : 'Menunggu pembayaran' }}
                </span>
                <p class="text-[12px] font-medium text-white/55">{{ $invoice->invoice_no }}</p>
            </div>

            <div class="flex items-center gap-3">
                <span class="flex size-[44px] shrink-0 items-center justify-center rounded-[14px] border border-white/28 bg-white/12"><x-icon name="bike" /></span>
                <div class="flex min-w-0 flex-col gap-0.5">
                    <p class="text-[17px] font-semibold">{{ $invoice->session->plate_snapshot }}</p>
                    <p class="text-[12px] text-white/60">{{ $invoice->session->zone->name }} · durasi {{ Fmt::duration($invoice->duration_minutes) }}</p>
                </div>
            </div>

            <div class="h-px bg-white/14"></div>

            <div class="flex flex-col items-center gap-0.5">
                <p class="text-[13px] font-medium text-white/70">Total Tagihan</p>
                <p class="text-[44px] font-semibold">{{ Fmt::rupiah($invoice->amount) }}</p>
                <p class="text-[12px] text-white/55">Tagihan berlaku sampai {{ $invoice->expires_at->format('H.i') }} WIB</p>
            </div>
        </div>

        <p class="text-[16px] font-semibold">Pilih Metode Pembayaran</p>

        <form method="POST" action="{{ route('pay.start', $invoice) }}" class="flex flex-col gap-[18px]">
            @csrf
            @if ($qrisAvailable)
                <x-pay.method-card name="method" value="qris" icon="qr" title="QRIS" badge="Direkomendasikan"
                    desc="Bayar lewat e-wallet atau m-banking. Status otomatis lunas."
                    hint="Instan · Tanpa antre · Semua e-wallet" />
            @else
                <p class="rounded-[20px] border border-white/20 bg-white/6 px-4 py-3 text-[13px] text-white/65">QRIS belum tersedia saat ini. Silakan bayar tunai di loket.</p>
            @endif

            <x-pay.method-card name="method" value="cash" icon="cash" title="Tunai"
                desc="Bayar langsung ke petugas di loket keluar."
                hint="Di loket · Uang pas disarankan" />

            @error('method')
                <p class="text-[12px] text-[#FF9FB0]">{{ $message }}</p>
            @enderror
        </form>

        <div class="flex items-start gap-[10px] rounded-[20px] border border-[#6ED4F0]/35 bg-[#6ED4F0]/10 p-[14px]">
            <x-icon name="info" class="text-white" />
            <p class="flex-1 text-[12px] text-white/80">Pembayaran tunai dikonfirmasi petugas di loket keluar. Setelah lunas, Anda punya 15 menit untuk keluar gerbang.</p>
        </div>
    @elseif ($status === 'paid')
        <div class="flex flex-col items-center gap-3 rounded-[28px] border border-white/30 bg-white/8 p-[18px] text-center">
            <span class="inline-flex items-center gap-[6px] rounded-full border border-[#3ddb99]/55 bg-[#3ddb99]/16 px-[10px] py-[5px] text-[12px] font-semibold text-[#3ddb99]">Lunas</span>
            <p class="text-[20px] font-semibold">Tagihan sudah dibayar</p>
            <p class="text-[13px] text-white/70">{{ $invoice->invoice_no }} · {{ Fmt::rupiah($invoice->amount) }}</p>
            <x-ui.button href="{{ route('billing') }}">Lihat Tagihan</x-ui.button>
        </div>
    @else
        {{-- Kedaluwarsa (PAY-12) --}}
        <div class="flex flex-col items-center gap-3 rounded-[28px] border border-white/30 bg-white/8 p-[18px] text-center">
            <span class="inline-flex items-center gap-[6px] rounded-full border border-[#FF6B7A]/55 bg-[#FF6B7A]/16 px-[10px] py-[5px] text-[12px] font-semibold text-[#FF6B7A]">
                <span class="size-[6px] rounded-full bg-[#FF6B7A]"></span>Kedaluwarsa
            </span>
            <p class="text-[20px] font-semibold">Tagihan kedaluwarsa</p>
            <p class="text-[13px] text-white/70">Masa berlaku {{ $invoice->invoice_no }} sudah habis. Nominal akan dihitung ulang sesuai durasi parkir terbaru.</p>
            <form method="POST" action="{{ route('sessions.invoice', $invoice->session) }}" class="w-full">
                @csrf
                <x-ui.button type="submit">Buat Tagihan Baru</x-ui.button>
            </form>
        </div>
    @endif

</x-layouts.main>