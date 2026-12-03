<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:24px;background:#0A0F40;color:#fff;border-radius:16px">
    <h2 style="margin:0 0 12px">Halo, {{ $user->name }}</h2>
    <p>Kami menerima permintaan untuk mengatur ulang kata sandi akun Parkir UBSI Anda. Tautan berlaku 30 menit dan hanya bisa dipakai sekali.</p>
    <p>
        <a href="{{ $url }}" style="display:inline-block;padding:12px 24px;background:#fff;color:#0A0F40;border-radius:12px;text-decoration:none;font-weight:bold">Buat Kata Sandi Baru</a>
    </p>
    <p style="font-size:12px;opacity:.7">Jika Anda tidak meminta ini, abaikan email ini. Kata sandi Anda tidak akan berubah.</p>
</div>