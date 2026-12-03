@use('App\Support\Fmt')
@php $t = $report['totals']; @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Parkir</title>
    <style>
        @page { margin: 24px 28px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #111827; }
        h1 { font-size: 16px; margin: 0; color: #0A0F40; }
        h2 { font-size: 12px; margin: 16px 0 6px; color: #0A0F40; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 9px; color: #6b7280; border-bottom: 1px solid #9ca3af; padding: 4px 3px; }
        td { padding: 4px 3px; border-bottom: 1px solid #e5e7eb; }
        .r { text-align: right; }
        .total td { font-weight: bold; border-top: 2px solid #0A0F40; }
        .sub { color: #6b7280; margin: 2px 0 0; }
    </style>
</head>
<body>
    <h1>Laporan Parkir UBSI Slipi</h1>
    <p class="sub">Periode {{ $report['from']->translatedFormat('j M Y') }} sampai {{ $report['to']->translatedFormat('j M Y') }} · {{ $operator }}</p>

    <h2>Harian</h2>
    <table>
        <tr><th>Tanggal</th><th class="r">Masuk</th><th class="r">Keluar</th><th class="r">Trx QRIS</th><th class="r">QRIS</th><th class="r">Trx Tunai</th><th class="r">Tunai</th><th class="r">Total</th></tr>
        @foreach ($report['days'] as $d)
            <tr>
                <td>{{ $d['date']->translatedFormat('D, j M Y') }}</td>
                <td class="r">{{ $d['in'] }}</td><td class="r">{{ $d['out'] }}</td>
                <td class="r">{{ $d['qris_n'] }}</td><td class="r">{{ Fmt::rupiah($d['qris']) }}</td>
                <td class="r">{{ $d['cash_n'] }}</td><td class="r">{{ Fmt::rupiah($d['cash']) }}</td>
                <td class="r">{{ Fmt::rupiah($d['qris'] + $d['cash']) }}</td>
            </tr>
        @endforeach
        <tr class="total">
            <td>Total</td><td class="r">{{ $t['in'] }}</td><td class="r">{{ $t['out'] }}</td>
            <td class="r">{{ $t['qris_n'] }}</td><td class="r">{{ Fmt::rupiah($t['qris']) }}</td>
            <td class="r">{{ $t['cash_n'] }}</td><td class="r">{{ Fmt::rupiah($t['cash']) }}</td>
            <td class="r">{{ Fmt::rupiah($t['total']) }}</td>
        </tr>
    </table>

    <h2>Per Zona</h2>
    <table>
        <tr><th>Zona</th><th class="r">Sesi</th><th class="r">Transaksi</th><th class="r">Pendapatan</th></tr>
        @forelse ($report['zones'] as $z)
            <tr><td>{{ $z['name'] }}</td><td class="r">{{ $z['sessions'] }}</td><td class="r">{{ $z['trx'] }}</td><td class="r">{{ Fmt::rupiah($z['total']) }}</td></tr>
        @empty
            <tr><td colspan="4">Belum ada transaksi.</td></tr>
        @endforelse
    </table>

    <h2>Per Petugas (tunai dikonfirmasi)</h2>
    <table>
        <tr><th>Petugas</th><th class="r">Transaksi</th><th class="r">Total</th></tr>
        @forelse ($report['staff'] as $s)
            <tr><td>{{ $s['name'] }}</td><td class="r">{{ $s['n'] }}</td><td class="r">{{ Fmt::rupiah($s['total']) }}</td></tr>
        @empty
            <tr><td colspan="3">Belum ada tunai yang dikonfirmasi petugas.</td></tr>
        @endforelse
    </table>

    <p class="sub" style="margin-top: 14px;">Dicetak {{ now()->translatedFormat('j M Y, H.i') }} WIB.</p>
</body>
</html>