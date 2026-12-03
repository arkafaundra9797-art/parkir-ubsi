@use('App\Support\Fmt')
@php
    $input = 'h-[48px] rounded-[12px] border border-white/22 bg-white/12 px-3 text-[14px] text-white outline-none [color-scheme:dark]';
    $t = $report['totals'];
    $q = ['from' => $report['from']->toDateString(), 'to' => $report['to']->toDateString()];
@endphp
<x-layouts.admin title="Laporan" active="reports">

    @if ($errors->any())
        <p class="rounded-[16px] border border-[#FF6B7A]/50 bg-[#FF6B7A]/12 px-4 py-3 text-[14px] text-[#FF9FB0]">{{ $errors->first() }}</p>
    @endif

    <form method="GET" action="{{ route('admin.reports') }}" class="flex flex-wrap items-center gap-2 rounded-[28px] border border-white/30 bg-white/8 p-4">
        <input type="date" name="from" value="{{ $q['from'] }}" class="{{ $input }}">
        <span class="text-white/50">sampai</span>
        <input type="date" name="to" value="{{ $q['to'] }}" class="{{ $input }}">
        <button class="h-[48px] rounded-[12px] bg-white px-5 text-[14px] font-semibold text-navy">Tampilkan</button>
        <span class="mx-1 hidden h-6 w-px bg-white/20 md:block"></span>
        <a href="{{ route('admin.reports.export', $q + ['format' => 'csv']) }}" class="flex h-[48px] items-center rounded-[12px] border border-white/25 bg-white/10 px-5 text-[14px] font-semibold">Ekspor Excel (CSV)</a>
        <a href="{{ route('admin.reports.export', $q + ['format' => 'pdf']) }}" class="flex h-[48px] items-center rounded-[12px] border border-white/25 bg-white/10 px-5 text-[14px] font-semibold">Ekspor PDF</a>
    </form>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ([
            ['Total pendapatan', Fmt::rupiah($t['total'])],
            ['QRIS', Fmt::rupiah($t['qris']) . ' (' . $t['qris_n'] . ')'],
            ['Tunai', Fmt::rupiah($t['cash']) . ' (' . $t['cash_n'] . ')'],
            ['Masuk / Keluar', $t['in'] . ' / ' . $t['out']],
        ] as [$label, $value])
            <div class="rounded-[22px] border border-white/30 bg-white/8 p-4">
                <p class="text-[12px] text-white/60">{{ $label }}</p>
                <p class="text-[20px] font-semibold leading-tight">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    {{-- Harian --}}
    <div class="overflow-x-auto rounded-[28px] border border-white/30 bg-white/8 p-5">
        <p class="mb-3 text-[18px] font-semibold">Harian</p>
        <table class="w-full min-w-[640px] text-left text-[13px]">
            <thead class="text-[12px] text-white/55">
                <tr>
                    <th class="py-2">Tanggal</th><th class="text-right">Masuk</th><th class="text-right">Keluar</th>
                    <th class="text-right">QRIS</th><th class="text-right">Tunai</th><th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['days'] as $d)
                    <tr class="border-t border-white/10">
                        <td class="py-2">{{ $d['date']->translatedFormat('D, j M') }}</td>
                        <td class="text-right">{{ $d['in'] }}</td>
                        <td class="text-right">{{ $d['out'] }}</td>
                        <td class="text-right">{{ Fmt::rupiah($d['qris']) }} <span class="text-white/45">({{ $d['qris_n'] }})</span></td>
                        <td class="text-right">{{ Fmt::rupiah($d['cash']) }} <span class="text-white/45">({{ $d['cash_n'] }})</span></td>
                        <td class="text-right font-semibold">{{ Fmt::rupiah($d['qris'] + $d['cash']) }}</td>
                    </tr>
                @endforeach
                <tr class="border-t-2 border-white/25 font-bold">
                    <td class="py-2">Total</td><td class="text-right">{{ $t['in'] }}</td><td class="text-right">{{ $t['out'] }}</td>
                    <td class="text-right">{{ Fmt::rupiah($t['qris']) }}</td><td class="text-right">{{ Fmt::rupiah($t['cash']) }}</td><td class="text-right">{{ Fmt::rupiah($t['total']) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="grid gap-5 md:grid-cols-2">
        <div class="rounded-[28px] border border-white/30 bg-white/8 p-5">
            <p class="mb-3 text-[18px] font-semibold">Per Zona</p>
            @forelse ($report['zones'] as $z)
                <div class="flex items-center justify-between border-t border-white/10 py-2 text-[14px]">
                    <span>{{ $z['name'] }} <span class="text-[12px] text-white/50">· {{ $z['sessions'] }} sesi</span></span>
                    <span class="font-semibold">{{ Fmt::rupiah($z['total']) }}</span>
                </div>
            @empty
                <p class="py-4 text-center text-[13px] text-white/55">Belum ada transaksi.</p>
            @endforelse
        </div>

        <div class="rounded-[28px] border border-white/30 bg-white/8 p-5">
            <p class="mb-3 text-[18px] font-semibold">Per Petugas (tunai dikonfirmasi)</p>
            @forelse ($report['staff'] as $s)
                <div class="flex items-center justify-between border-t border-white/10 py-2 text-[14px]">
                    <span>{{ $s['name'] }} <span class="text-[12px] text-white/50">· {{ $s['n'] }} transaksi</span></span>
                    <span class="font-semibold">{{ Fmt::rupiah($s['total']) }}</span>
                </div>
            @empty
                <p class="py-4 text-center text-[13px] text-white/55">Belum ada tunai yang dikonfirmasi petugas.</p>
            @endforelse
        </div>
    </div>

</x-layouts.admin>