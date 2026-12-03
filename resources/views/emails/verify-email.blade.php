<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:24px;background:#0A0F40;color:#fff;border-radius:16px">
    <h2 style="margin:0 0 12px">Halo, {{ $user->name }}</h2>
    <p>Terima kasih telah mendaftar di Parkir UBSI. Klik tombol di bawah untuk memverifikasi email Anda. Tautan berlaku 24 jam.</p>
    <p>
        <a href="{{ $url }}" style="display:inline-block;padding:12px 24px;background:#fff;color:#0A0F40;border-radius:12px;text-decoration:none;font-weight:bold">Verifikasi Email</a>
    </p>
    <p style="font-size:12px;opacity:.7">Jika Anda tidak merasa mendaftar, abaikan email ini.</p>
</div>