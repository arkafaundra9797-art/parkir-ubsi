@use('App\Support\Fmt')
@php
    $exited = $session->status->value === 'exited';
    $entryMethod = ['qr' => 'Scan QR', 'manual_code' => 'Kode manual', 'staff' => 'Petugas'][$session->entry_method] ?? $session->entry_method;
    $lastPaid = $lines->last()['paid_at'] ?? $session->paid_at;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Struk {{ $session->ticket_no }}</title>
    <style>
        @page { margin: 26px 28px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #111827; }
        table { width: 100%; border-collapse: collapse; }
        .head { background: #0A0F40; color: #ffffff; }
        .head td { padding: 12px 14px; vertical-align: middle; }
        .title { font-size: 14px; font-weight: bold; }
        .sub { font-size: 9px; color: #c7cbe8; }
        .badge { background: #16a34a; color: #ffffff; font-size: 9px; font-weight: bold; padding: 3px 9px; }
        h3 { font-size: 11px; margin: 16px 0 6px; color: #0A0F40; border-bottom: 1px solid #d1d5db; padding-bottom: 4px; }
        .row td { padding: 4px 0; vertical-align: top; }
        .label { color: #6b7280; width: 38%; }
        .val { text-align: right; font-weight: bold; }
        .lines th { text-align: left; font-size: 9px; color: #6b7280; padding: 4px 0; border-bottom: 1px solid #d1d5db; }
        .lines td { padding: 6px 0; border-bottom: 1px solid #f3f4f6; vertical-align: top; }
        .small { font-size: 8px; color: #6b7280; }
        .total { background: #f3f4f6; }
        .total td { padding: 10px 12px; }
        .grand { font-size: 16px; font-weight: bold; color: #0A0F40; text-align: right; }
        .foot { margin-top: 18px; text-align: center; font-size: 8px; color: #6b7280; }
    </style>
</head>
<body>

    <table class="head">
        <tr>
            @if ($logo)
                <td style="width: 46px;"><img src="{{ $logo }}" width="40" height="40" alt=""></td>
            @endif
            <td>
                <div class="title">Struk Pembayaran Parkir</div>
                <div class="sub">UBSI Slipi · Parkir Kampus</div>
            </td>
            <td style="text-align: right;"><span class="badge">{{ $exited ? 'SELESAI' : 'LUNAS' }}</span></td>
        </tr>
    </table>

    <h3>Kendaraan</h3>
    <table class="row">
        <tr><td class="label">No. Tiket</td><td class="val">{{ $session->ticket_no }}</td></tr>
        <tr><td class="label">Plat Nomor</td><td class="val">{{ $session->plate_snapshot }}</td></tr>
        <tr><td class="label">Jenis</td><td class="val">Sepeda motor</td></tr>
        <tr><td class="label">Zona / Baris</td><td class="val">{{ $session->zone->name }} · {{ $session->row->code }}</td></tr>
    </table>

    <h3>Waktu</h3>
    <table class="row">
        <tr><td class="label">Masuk</td><td class="val">{{ $session->entered_at->translatedFormat('j M Y, H.i') }} WIB<br><span class="small">{{ $session->entryGate->name }} · {{ $entryMethod }}</span></td></tr>
        <tr><td class="label">Bayar</td><td class="val">{{ $lastPaid->translatedFormat('j M Y, H.i') }} WIB</td></tr>
        <tr>
            <td class="label">Keluar</td>
            <td class="val">
                @if ($exited)
                    {{ $session->exited_at->translatedFormat('j M Y, H.i') }} WIB
                    @if ($exitGate)<br><span class="small">{{ $exitGate->name }}</span>@endif
                @else
                    Belum keluar
                @endif
            </td>
        </tr>
        <tr><td class="label">Durasi</td><td class="val">{{ $duration }}</td></tr>
    </table>

    <h3>Rincian Pembayaran</h3>
    <table class="lines">
        <tr><th>Keterangan</th><th>Metode</th><th style="text-align: right;">Jumlah</th></tr>
        @foreach ($lines as $line)
            <tr>
                <td>
                    {{ $line['label'] }}<br>
                    <span class="small">{{ $line['invoice_no'] }} · {{ $line['trx_no'] }}<br>{{ $line['paid_at']->translatedFormat('j M Y, H.i') }} WIB</span>
                </td>
                <td>{{ $line['method'] }}</td>
                <td style="text-align: right; font-weight: bold;">{{ Fmt::rupiah($line['amount']) }}</td>
            </tr>
        @endforeach
    </table>

    <table class="total" style="margin-top: 10px;">
        <tr>
            <td style="font-weight: bold;">Total Dibayar</td>
            <td class="grand">{{ Fmt::rupiah($total) }}</td>
        </tr>
    </table>

    <div class="foot">
        {{ $operator }}<br>
        Struk ini sah tanpa tanda tangan. Dicetak {{ now()->translatedFormat('j M Y, H.i') }} WIB.<br>
        Terima kasih telah parkir di UBSI Slipi.
    </div>

</body>
</html>