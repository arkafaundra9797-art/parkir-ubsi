<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Papan QR {{ $gate->code }}</title>
    <style>
        @page { margin: 0; }
        body { font-family: 'DejaVu Sans', sans-serif; margin: 0; color: #0A0F40; text-align: center; }
        .head { background: #0A0F40; color: #fff; padding: 26px 20px; }
        .head h1 { font-size: 30px; margin: 8px 0 0; }
        .head p { font-size: 14px; margin: 6px 0 0; color: #c7cbe8; }
        .qr { margin: 34px auto 10px; }
        .gate { font-size: 20px; font-weight: bold; margin-top: 6px; }
        .manual { margin: 28px 60px 0; border: 3px solid #0A0F40; padding: 16px 10px; }
        .manual small { display: block; font-size: 14px; color: #475569; }
        .manual strong { display: block; font-size: 54px; letter-spacing: 12px; margin-top: 4px; }
        .steps { margin: 26px 70px 0; text-align: left; font-size: 15px; line-height: 1.7; }
        .foot { position: absolute; bottom: 24px; left: 0; right: 0; font-size: 11px; color: #64748b; }
    </style>
</head>
<body>
    <div class="head">
        @if ($logo)
            <img src="{{ $logo }}" width="54" height="54" alt="">
        @endif
        <h1>SCAN UNTUK MASUK PARKIR</h1>
        <p>UBSI Slipi · Parkir Kampus</p>
    </div>

    <div class="qr"><img src="{{ $qr }}" width="330" height="330" alt="QR gerbang"></div>
    <div class="gate">{{ $gate->name }}</div>

    <div class="manual">
        <small>Tidak bisa scan? Masukkan kode manual di aplikasi</small>
        <strong>{{ $gate->manual_code }}</strong>
    </div>

    <div class="steps">
        1. Buka aplikasi Parkir UBSI, lalu pilih <b>Scan QR Masuk</b>.<br>
        2. Arahkan kamera ke kode di atas.<br>
        3. Tiket digital Anda aktif. Simpan QR keluar setelah membayar.
    </div>

    <div class="foot">{{ $operator }} · Kode {{ $gate->code }} · Kunci versi {{ $gate->key_version }} · Dicetak {{ now()->translatedFormat('j M Y') }}</div>
</body>
</html>