@use('App\Support\Fmt')
@php
    $statusChip = [
        'active' => ['Sedang parkir', '#FFC74D'],
        'awaiting_payment' => ['Menunggu bayar', '#6ED4F0'],
        'paid' => ['Lunas', '#3ddb99'],
        'exited' => ['Selesai', '#9aa3d6'],
        'void' => ['Dibatalkan', '#FF6B7A'],
    ];
    $verifyChip = [
        'verified' => ['Terverifikasi', '#3ddb99'],
        'pending' => ['Menunggu verifikasi', '#FFC74D'],
        'rejected' => ['Ditolak', '#FF6B7A'],
    ];
@endphp
<x-layouts.staff title="Cari Plat" active="plate">

    @if ($errors->any())
        <p class="rounded-[16px] border border-[#FF6B7A]/50 bg-[#FF6B7A]/12 px-4 py-3 text-[14px] text-[#FF9FB0]">{{ $errors->first() }}</p>
    @endif

    <form method="GET" action="{{ route('staff.plate') }}" class="flex gap-2 rounded-[28px] border border-white/30 bg-white/8 p-4">
        <input name="q" value="{{ $q }}" placeholder="Ketik plat, mis. B 7712 atau 7712" autocomplete="off" autofocus
            class="h-[56px] min-w-0 flex-1 rounded-[16px] border border-white/22 bg-white/12 px-4 text-[18px] font-semibold uppercase text-white outline-none placeholder:text-[14px] placeholder:font-normal placeholder:normal-case placeholder:text-white/40">
        <button class="h-[56px] shrink-0 rounded-[16px] bg-white px-6 text-[15px] font-semibold text-navy">Cari</button>
    </form>

    @if ($searched && $items->isEmpty())
        <p class="rounded-[24px] border border-white/20 bg-white/6 py-8 text-center text-[14px] text-white/55">Tidak ada kendaraan dengan plat itu.</p>
    @endif

    @foreach ($items as $item)
        @php
            $v = $item['vehicle'];
            $s = $item['active'];
            [$vText, $vColor] = $verifyChip[$v->verification_status->value];
        @endphp
        <div x-data="{ open: null }" class="flex flex-col gap-4 rounded-[28px] border border-white/30 bg-white/8 p-5">

            {{-- Kendaraan --}}
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-[30px] font-semibold leading-tight">{{ $v->plate_number }}</p>
                    <p class="text-[13px] text-white/65">{{ $v->user->name }} · {{ ucfirst($v->user->role->value) }} {{ $v->user->identity_number }}</p>
                </div>
                <span class="inline-flex items-center gap-[6px] rounded-full border px-3 py-1 text-[12px] font-semibold"
                    style="color: {{ $vColor }}; background: {{ $vColor }}29; border-color: {{ $vColor }}8c">{{ $vText }}</span>
            </div>

            {{-- Sesi aktif --}}
            @if ($s)
                @php [$sText, $sColor] = $statusChip[$s->status->value]; @endphp
                <div class="flex flex-col gap-3 rounded-[22px] border border-white/20 bg-white/8 p-4">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-[6px] rounded-full border px-3 py-1 text-[12px] font-semibold"
                            style="color: {{ $sColor }}; background: {{ $sColor }}29; border-color: {{ $sColor }}8c">{{ $sText }}</span>
                        <p class="text-[12px] font-medium text-white/55">{{ $s->ticket_no }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-x-4 gap-y-1 text-[13px]">
                        <span class="text-white/60">Zona / Baris</span><span class="text-right font-medium">{{ $s->zone->name }} · {{ $s->row->code }}</span>
                        <span class="text-white/60">Masuk</span><span class="text-right font-medium">{{ $s->entered_at->translatedFormat('j M, H.i') }} WIB</span>
                        <span class="text-white/60">Durasi berjalan</span><span class="text-right font-medium">{{ Fmt::duration($item['minutes']) }}</span>
                        <span class="text-white/60">Sudah dibayar</span><span class="text-right font-medium">{{ Fmt::rupiah($s->amount_paid) }}</span>
                    </div>

                    @if ($item['due'] > 0)
                        <div class="flex items-center justify-between rounded-[16px] border border-[#FFC74D]/50 bg-[#FFC74D]/12 px-4 py-3">
                            <span class="text-[13px] text-[#FFC74D]">Tagihan tertunggak (terima tunai saat keluar manual)</span>
                            <span class="text-[22px] font-bold">{{ Fmt::rupiah($item['due']) }}</span>
                        </div>
                    @else
                        <p class="rounded-[16px] border border-[#3ddb99]/40 bg-[#3ddb99]/10 px-4 py-3 text-[13px] text-[#3ddb99]">Tidak ada tagihan tertunggak.</p>
                    @endif

                    <div class="grid gap-2 md:grid-cols-2">
                        <button type="button" @click="open = open === 'exit' ? null : 'exit'" class="h-[56px] rounded-[16px] bg-white text-[15px] font-semibold text-navy">Keluar Manual</button>
                        @if (in_array($s->status->value, ['active', 'awaiting_payment'], true))
                            <button type="button" @click="open = open === 'void' ? null : 'void'" class="h-[56px] rounded-[16px] border border-[#FF6B7A]/60 bg-[#FF6B7A]/12 text-[15px] font-semibold text-[#FF9FB0]">Batalkan Sesi (Void)</button>
                        @endif
                    </div>

                    <form x-show="open === 'exit'" x-cloak method="POST" action="{{ route('staff.sessions.manual-exit', $s) }}" class="flex flex-col gap-2">
                        @csrf
                        <input name="reason" placeholder="Alasan keluar manual (wajib), mis. tiket hilang" autocomplete="off"
                            class="h-[52px] rounded-[14px] border border-white/22 bg-white/12 px-4 text-[14px] text-white outline-none placeholder:text-white/40">
                        <button class="h-[56px] rounded-[16px] bg-[#3ddb99] text-[16px] font-bold text-[#04231a]">
                            {{ $item['due'] > 0 ? 'Terima Tunai ' . Fmt::rupiah($item['due']) . ' & Keluarkan' : 'Keluarkan Kendaraan' }}
                        </button>
                    </form>

                    <form x-show="open === 'void'" x-cloak method="POST" action="{{ route('staff.sessions.void', $s) }}" class="flex flex-col gap-2">
                        @csrf
                        <input name="reason" placeholder="Alasan pembatalan (wajib), mis. salah masuk" autocomplete="off"
                            class="h-[52px] rounded-[14px] border border-white/22 bg-white/12 px-4 text-[14px] text-white outline-none placeholder:text-white/40">
                        <button class="h-[56px] rounded-[16px] bg-[#FF6B7A] text-[16px] font-bold text-white">Batalkan Sesi dan Bebaskan Slot</button>
                    </form>
                </div>
            @else
                <p class="rounded-[18px] border border-white/15 bg-white/5 px-4 py-3 text-[13px] text-white/55">Tidak ada sesi parkir aktif.</p>
            @endif

            {{-- Riwayat --}}
            @if ($item['history']->isNotEmpty())
                <div class="flex flex-col gap-1">
                    <p class="text-[13px] font-semibold text-white/70">Riwayat terakhir</p>
                    @foreach ($item['history'] as $h)
                        @php [$hText, $hColor] = $statusChip[$h->status->value]; @endphp
                        <div class="flex items-center justify-between rounded-[14px] bg-white/5 px-3 py-2 text-[13px]">
                            <span class="text-white/75">{{ $h->entered_at->translatedFormat('j M, H.i') }} · {{ $h->ticket_no }}</span>
                            <span class="flex items-center gap-3">
                                <span class="font-medium">{{ Fmt::rupiah($h->amount_paid) }}</span>
                                <span class="text-[12px] font-semibold" style="color: {{ $hColor }}">{{ $hText }}</span>
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach

</x-layouts.staff>