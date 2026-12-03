@php
    $input = 'h-[52px] w-full rounded-[14px] border border-white/22 bg-white/12 px-4 text-[15px] text-white outline-none placeholder:text-white/40';
    $area = 'w-full rounded-[14px] border border-white/22 bg-white/12 p-4 text-[14px] text-white outline-none placeholder:text-white/40';
@endphp
<x-layouts.admin title="Pengaturan" active="settings">

    @if ($errors->any())
        <p class="rounded-[16px] border border-[#FF6B7A]/50 bg-[#FF6B7A]/12 px-4 py-3 text-[14px] text-[#FF9FB0]">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="flex flex-col gap-5">
        @csrf

        <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-5">
            <p class="text-[18px] font-semibold">Waktu dan Batas</p>
            <div class="grid gap-3 md:grid-cols-2">
                @foreach ([
                    ['invoice_ttl_minutes', 'Masa berlaku tagihan (menit)', '5 sampai 60. Nominal tagihan terkunci selama ini.'],
                    ['exit_window_minutes', 'Batas waktu keluar setelah bayar (menit)', '5 sampai 60. Lewat dari ini, QR keluar kedaluwarsa.'],
                    ['availability_ok_pct', 'Ambang status Longgar (%)', '5 sampai 50. Longgar bila slot kosong sama atau di atas persen ini.'],
                    ['notif_retention_days', 'Retensi notifikasi (hari)', '7 sampai 365. Notifikasi lebih lama dihapus otomatis.'],
                    ['max_vehicles', 'Batas kendaraan per akun', '1 sampai 10.'],
                ] as [$name, $label, $hint])
                    <label class="flex flex-col gap-1">
                        <span class="text-[13px] font-medium text-white/80">{{ $label }}</span>
                        <input name="{{ $name }}" type="number" inputmode="numeric" value="{{ old($name, $v[$name]) }}" class="{{ $input }}">
                        <span class="text-[11px] text-white/50">{{ $hint }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-5">
            <p class="text-[18px] font-semibold">Pendaftaran dan Struk</p>
            <label class="flex flex-col gap-1">
                <span class="text-[13px] font-medium text-white/80">Domain email kampus yang diizinkan</span>
                <textarea name="allowed_email_domains" rows="3" class="{{ $area }}">{{ old('allowed_email_domains', $v['allowed_email_domains']) }}</textarea>
                <span class="text-[11px] text-white/50">Satu domain per baris, mis. bsi.ac.id. Subdomain (mis. student.bsi.ac.id) ikut diizinkan.</span>
            </label>
            <label class="flex flex-col gap-1">
                <span class="text-[13px] font-medium text-white/80">Nama pengelola (tampil di struk)</span>
                <input name="operator_name" value="{{ old('operator_name', $v['operator_name']) }}" class="{{ $input }}">
            </label>
        </div>

        <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-5">
            <p class="text-[18px] font-semibold">Halaman Tarif dan Informasi</p>
            <label class="flex items-center gap-3 text-[14px] text-white/90">
                <input type="checkbox" name="tariff_final" value="1" @checked(old('_token') ? old('tariff_final') : $v['tariff_final']) class="size-5 accent-[#4a5cff]">
                Tarif sudah final (sembunyikan catatan "Contoh tarif")
            </label>
            <label class="flex flex-col gap-1">
                <span class="text-[13px] font-medium text-white/80">Aturan parkir</span>
                <textarea name="parking_rules" rows="5" class="{{ $area }}">{{ old('parking_rules', $v['parking_rules']) }}</textarea>
                <span class="text-[11px] text-white/50">Satu aturan per baris, maksimal 10. Kosongkan untuk memakai aturan bawaan.</span>
            </label>
        </div>

        <button class="h-[56px] self-start rounded-[16px] bg-white px-8 text-[16px] font-semibold text-navy">Simpan Pengaturan</button>
    </form>

</x-layouts.admin>