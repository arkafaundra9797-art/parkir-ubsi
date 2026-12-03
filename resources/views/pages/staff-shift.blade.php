@use('App\Support\Fmt')
<x-layouts.staff title="Laporan Shift" active="shift">

    <form method="GET" action="{{ route('staff.shift') }}" class="flex flex-wrap items-center gap-3 rounded-[28px] border border-white/30 bg-white/8 p-4">
        <label for="date" class="text-[14px] font-medium text-white/80">Tanggal</label>
        <input id="date" type="date" name="date" value="{{ $date->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}"
            class="h-[52px] rounded-[14px] border border-white/22 bg-white/12 px-4 text-[15px] text-white outline-none [color-scheme:dark]">
        <button class="h-[52px] rounded-[14px] bg-white px-6 text-[15px] font-semibold text-navy">Tampilkan</button>
    </form>

    @error('date')
        <p class="rounded-[16px] border border-[#FF6B7A]/50 bg-[#FF6B7A]/12 px-4 py-3 text-[14px] text-[#FF9FB0]">Format tanggal tidak valid.</p>
    @enderror

    <div class="grid grid-cols-2 gap-3">
        <div class="rounded-[24px] border border-white/30 bg-white/8 p-4">
            <p class="text-[13px] text-white/65">Transaksi tunai</p>
            <p class="text-[34px] font-semibold leading-tight">{{ $payments->count() }}</p>
        </div>
        <div class="rounded-[24px] border border-[#3ddb99]/40 bg-[#3ddb99]/10 p-4">
            <p class="text-[13px] text-white/65">Total tunai diterima</p>
            <p class="text-[34px] font-semibold leading-tight">{{ Fmt::rupiah($total) }}</p>
        </div>
    </div>

    <div class="flex flex-col gap-2 rounded-[28px] border border-white/30 bg-white/8 p-5">
        <p class="text-[18px] font-semibold">Rincian · {{ $date->translatedFormat('l, j M Y') }}</p>

        @forelse ($payments as $p)
            @unless ($loop->first)
                <div class="h-px bg-white/12"></div>
            @endunless
            <div class="flex items-center gap-3 py-1">
                <span class="w-[52px] shrink-0 text-[13px] font-medium text-white/60">{{ $p->paid_at->format('H.i') }}</span>
                <span class="flex min-w-0 flex-1 flex-col">
                    <span class="truncate text-[15px] font-semibold">{{ $p->invoice->session->plate_snapshot }}</span>
                    <span class="text-[12px] text-white/50">{{ $p->trx_no }}</span>
                </span>
                <span class="shrink-0 text-[16px] font-semibold">{{ Fmt::rupiah($p->amount) }}</span>
            </div>
        @empty
            <p class="py-8 text-center text-[13px] text-white/55">Belum ada transaksi tunai pada tanggal ini.</p>
        @endforelse
    </div>

</x-layouts.staff>