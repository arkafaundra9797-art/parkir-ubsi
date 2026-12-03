@use('App\Support\Fmt')
<x-layouts.admin title="Dashboard" active="home">

    {{-- Perlu tindakan --}}
    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
        @foreach ([
            ['Akun menunggu persetujuan', $todo['accounts'], 'admin.users', ['status' => 'pending_approval']],
            ['Kendaraan menunggu verifikasi', $todo['vehicles'], 'staff.vehicles', []],
            ['Pembayaran perlu tinjauan', $todo['review'], 'admin.transactions', []],
        ] as [$label, $n, $route, $params])
            @php $link = Route::has($route) ? route($route, $params) : null; @endphp
            <{{ $link ? 'a' : 'div' }} @if ($link) href="{{ $link }}" @endif
                class="flex items-center justify-between rounded-[22px] border px-5 py-4 {{ $n > 0 ? 'border-[#FFC74D]/50 bg-[#FFC74D]/10' : 'border-white/25 bg-white/8' }}">
                <span class="text-[14px] font-medium text-white/85">{{ $label }}</span>
                <span class="text-[28px] font-semibold leading-none">{{ $n }}</span>
            </{{ $link ? 'a' : 'div' }}>
        @endforeach
    </div>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        <div class="rounded-[24px] border border-white/30 bg-white/8 p-4">
            <p class="text-[13px] text-white/65">Slot kosong</p>
            <p class="text-[34px] font-semibold leading-tight">{{ $total['free'] }}<span class="text-[16px] font-medium text-white/55"> / {{ $total['capacity'] }}</span></p>
            <div class="mt-2"><x-ui.chip-status :status="$total['status']" /></div>
        </div>
        <div class="rounded-[24px] border border-white/30 bg-white/8 p-4">
            <p class="text-[13px] text-white/65">Masuk hari ini</p>
            <p class="text-[34px] font-semibold leading-tight">{{ $activity['masuk'] }}</p>
        </div>
        <div class="rounded-[24px] border border-white/30 bg-white/8 p-4">
            <p class="text-[13px] text-white/65">Keluar hari ini</p>
            <p class="text-[34px] font-semibold leading-tight">{{ $activity['keluar'] }}</p>
        </div>
        <div class="rounded-[24px] border border-[#3ddb99]/40 bg-[#3ddb99]/10 p-4">
            <p class="text-[13px] text-white/65">Pendapatan hari ini</p>
            <p class="text-[26px] font-semibold leading-tight">{{ Fmt::rupiah($qris['total'] + $cash['total']) }}</p>
            <p class="mt-1 text-[12px] text-white/55">{{ $qris['n'] + $cash['n'] }} transaksi</p>
        </div>
    </div>

    <div class="grid gap-5 md:grid-cols-[1fr_340px]">
        {{-- Grafik per jam --}}
        <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-5">
            <div class="flex items-center justify-between">
                <p class="text-[18px] font-semibold">Masuk dan Keluar per Jam</p>
                <div class="flex items-center gap-3 text-[12px] text-white/70">
                    <span class="flex items-center gap-1"><span class="size-[10px] rounded-[3px] bg-[#4A5CFF]"></span>Masuk</span>
                    <span class="flex items-center gap-1"><span class="size-[10px] rounded-[3px] bg-[#3ddb99]"></span>Keluar</span>
                </div>
            </div>
            <div class="flex h-[190px] items-end gap-[3px]">
                @foreach ($chart as $c)
                    @php
                        $hIn = $c['in'] > 0 ? max(4, $c['in'] / $chartMax * 100) : 0;
                        $hOut = $c['out'] > 0 ? max(4, $c['out'] / $chartMax * 100) : 0;
                    @endphp
                    <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1">
                        <div class="flex h-[160px] w-full items-end gap-[2px]" title="{{ sprintf('%02d', $c['h']) }}.00: masuk {{ $c['in'] }}, keluar {{ $c['out'] }}">
                            <span class="flex-1 rounded-t-[3px] bg-[#4A5CFF]" style="height: {{ $hIn }}%"></span>
                            <span class="flex-1 rounded-t-[3px] bg-[#3ddb99]" style="height: {{ $hOut }}%"></span>
                        </div>
                        <span class="text-[10px] text-white/50">{{ sprintf('%02d', $c['h']) }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Pendapatan per metode --}}
        <div class="flex flex-col gap-4 rounded-[28px] border border-white/30 bg-white/8 p-5">
            <p class="text-[18px] font-semibold">Pendapatan per Metode</p>
            @php $sum = max(1, $qris['total'] + $cash['total']); @endphp
            @foreach ([['QRIS', $qris, '#6ED4F0'], ['Tunai', $cash, '#FFC74D']] as [$label, $d, $color])
                <div class="flex flex-col gap-1">
                    <div class="flex items-center justify-between text-[14px]">
                        <span class="font-medium">{{ $label }} <span class="text-[12px] text-white/50">· {{ $d['n'] }} transaksi</span></span>
                        <span class="font-semibold">{{ Fmt::rupiah($d['total']) }}</span>
                    </div>
                    <div class="h-[8px] overflow-hidden rounded-[4px] bg-white/12">
                        <div class="h-full rounded-[4px]" style="width: {{ $d['total'] / $sum * 100 }}%; background: {{ $color }}"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Per zona --}}
    <p class="text-[18px] font-semibold">Kapasitas per Zona</p>
    <div class="grid gap-3 md:grid-cols-2">
        @foreach ($zones as $zone)
            <div class="flex gap-3"><x-ui.zone-card :card="$zone" /></div>
        @endforeach
    </div>

</x-layouts.admin>