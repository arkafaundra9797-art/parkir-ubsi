@use('App\Support\Fmt')
@php
    $words = explode(' ', trim($user->name));
    $initials = collect($words)->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $roleLabel = ucfirst($user->role->value);
    $idLabel = ['mahasiswa' => 'NIM', 'dosen' => 'NIDN', 'staff' => 'NIP', 'petugas' => 'ID Petugas', 'admin' => 'ID Admin'][$user->role->value];
    [$chipText, $chipColor] = match ($user->status->value) {
        'active' => [$roleLabel . ' aktif', '#3ddb99'],
        'pending_approval' => ['Menunggu persetujuan', '#FFC74D'],
        default => ['Ditangguhkan', '#FF6B7A'],
    };
    $payLabel = ['qris' => 'QRIS', 'cash' => 'Tunai'][$user->default_payment_method] ?? 'Belum dipilih';
@endphp
<x-layouts.main title="Profil & Pengaturan" active="profile">
    <div x-data="{ sheet: @js($errors->has('phone') ? 'phone' : null) }" class="flex flex-col gap-[18px]">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <a href="{{ route('beranda') }}" aria-label="Kembali" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="back" /></a>
            <p class="text-[17px] font-semibold">Profil &amp; Pengaturan</p>
            <x-notif.bell />
        </div>

        {{-- Profil --}}
        <div class="flex flex-col items-center gap-2 rounded-[28px] border border-white/30 bg-white/8 p-5">
            <div class="relative size-[92px]">
                <div class="flex size-[84px] items-center justify-center rounded-full border-2 border-white/60 bg-gradient-to-br from-[#6ed4f0] to-[#4a5cff] text-[30px] font-semibold">{{ $initials }}</div>
                <span class="absolute bottom-0 right-0 flex size-[30px] items-center justify-center rounded-full border border-white/40 bg-[#4a5cff]">
                    <x-icon name="edit" style="width:14px;height:14px" />
                </span>
            </div>
            <p class="text-center text-[20px] font-semibold">{{ $user->name }}</p>
            <p class="text-[13px] text-white/65">{{ $idLabel }} {{ $user->identity_number }} · UBSI Slipi</p>
            <span class="inline-flex items-center gap-[6px] rounded-full border px-[10px] py-[5px] text-[12px] font-semibold"
                style="color: {{ $chipColor }}; background: {{ $chipColor }}29; border-color: {{ $chipColor }}8c">
                <span class="size-[6px] rounded-full" style="background: {{ $chipColor }}"></span>{{ $chipText }}
            </span>
        </div>

        {{-- Ringkasan bulan ini --}}
        <div class="flex flex-col gap-[10px]">
            <div class="flex items-center justify-between">
                <p class="text-[16px] font-semibold">Ringkasan Bulan Ini</p>
                <p class="text-[12px] font-medium text-white/60">{{ now()->translatedFormat('M Y') }}</p>
            </div>
            <div class="flex gap-[10px]">
                <x-ui.stat-tile icon="parking" :value="$summary['count']" label="Kali parkir" />
                <x-ui.stat-tile icon="receipt" :value="Fmt::compact($summary['total'])" label="Biaya (Rp)" />
                <x-ui.stat-tile icon="bike" :value="$summary['vehicles']" label="Kendaraan" />
            </div>
        </div>

        {{-- Kendaraan saya --}}
        <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <div class="flex items-center justify-between">
                <p class="text-[16px] font-semibold">Kendaraan Saya</p>
                <p class="text-[12px] font-medium text-white/60">{{ $vehicles->count() }} terdaftar</p>
            </div>

            @forelse ($vehicles as $vehicle)
                <x-vehicle.card :vehicle="$vehicle" />
            @empty
                <p class="py-2 text-center text-[13px] text-white/60">Belum ada kendaraan terdaftar.</p>
            @endforelse

            @if ($vehicles->count() < $maxVehicles)
                <a href="{{ route('vehicles.create') }}" class="flex h-[48px] items-center justify-center gap-2 rounded-[16px] border border-dashed border-white/30 bg-white/5 text-[14px] font-medium text-white/90">
                    <x-icon name="plus" />Tambah Kendaraan
                </a>
            @else
                <p class="text-center text-[12px] text-white/60">Batas {{ $maxVehicles }} kendaraan per akun tercapai.</p>
            @endif
            <p class="text-[11px] text-white/55">Plat nomor harus sesuai STNK. Perubahan diverifikasi petugas gerbang.</p>
        </div>

        {{-- Data akun --}}
        <div class="flex flex-col gap-1 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <p class="text-[16px] font-semibold">Data Akun</p>
            <x-ui.row-link icon="mail" label="Email" :value="$user->email" :chev="false" />
            <div class="h-px bg-white/14"></div>
            <x-ui.row-link icon="phone" label="No. WhatsApp" :value="$user->phone ? Fmt::phone($user->phone) : 'Belum diisi'" role="button" @click="sheet = 'phone'" />
            <div class="h-px bg-white/14"></div>
            <x-ui.row-link icon="card" label="Metode Bayar Utama" :value="$payLabel" role="button" @click="sheet = 'pay'" />
        </div>

        {{-- Keamanan --}}
        <div class="flex flex-col gap-1 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <p class="text-[16px] font-semibold">Keamanan</p>
            <x-ui.row-link icon="lock" label="Reset Kata Sandi" href="{{ Route::has('password.change') ? route('password.change') : '#' }}" />
            <div class="h-px bg-white/14"></div>
            <x-ui.row-toggle icon="shield" title="Verifikasi Dua Langkah" desc="Kode OTP saat masuk di perangkat baru" key="two_factor" :on="(bool) $user->two_factor_enabled" />
        </div>

        {{-- Preferensi --}}
        <div class="flex flex-col gap-1 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <p class="text-[16px] font-semibold">Preferensi</p>
            <x-ui.row-toggle icon="clock" title="Pengingat Batas Keluar" :desc="$window . ' menit setelah pembayaran'" key="exit_reminder" :on="$prefs['exit_reminder']" />
            <div class="h-px bg-white/14"></div>
            <x-ui.row-toggle icon="parking" title="Info Slot Tersedia" :desc="'Kabari saat blok ' . ($zoneName ?? 'parkir') . ' longgar'" key="slot_alert" :on="$prefs['slot_alert']" />
            <div class="h-px bg-white/14"></div>
            <x-ui.row-toggle icon="bell" title="Notifikasi Pengumuman" desc="Penutupan & perbaikan area parkir" key="announcement_notif" :on="$prefs['announcement_notif']" />
            <div class="h-px bg-white/14"></div>
            <x-ui.row-link icon="globe" label="Bahasa" value="Indonesia" :chev="false" />
        </div>

        {{-- Bantuan --}}
        <div class="flex flex-col gap-1 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <p class="text-[16px] font-semibold">Bantuan</p>
            <x-ui.row-link icon="help" label="Pusat Bantuan" href="#" />
            <div class="h-px bg-white/14"></div>
            <x-ui.row-link icon="info" label="Kebijakan Privasi" href="#" />
        </div>

        {{-- Keluar akun --}}
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex h-[52px] w-full items-center justify-center gap-[10px] rounded-[16px] border border-[#FF6B7A]/45 bg-[#FF6B7A]/12 text-[15px] font-semibold text-[#ff8c99]">
                <x-icon name="logout" />Keluar Akun
            </button>
        </form>

        <p class="text-center text-[12px] text-white/45">Parkir UBSI · Versi 1.0.0 · UBSI Slipi</p>

        {{-- Sheet: No. WhatsApp --}}
        <div x-show="sheet === 'phone'" x-cloak x-transition.opacity @click.self="sheet = null"
            class="fixed inset-0 z-30 flex items-end justify-center bg-black/50 p-5">
            <form method="POST" action="{{ route('profile.update') }}" class="flex w-full max-w-[430px] flex-col gap-3 rounded-[28px] border border-white/30 bg-[#12175C] p-5">
                @csrf
                @method('PATCH')
                <p class="text-[17px] font-semibold">No. WhatsApp</p>
                <x-ui.input label="Nomor" icon="phone" type="tel" name="phone" inputmode="tel" placeholder="0812-3456-7890"
                    :value="old('phone', $user->phone ? Fmt::phone($user->phone) : '')" :error="$errors->first('phone')" />
                <x-ui.button type="submit">Simpan</x-ui.button>
                <x-ui.button variant="social" type="button" @click="sheet = null">Batal</x-ui.button>
            </form>
        </div>

        {{-- Sheet: Metode Bayar Utama --}}
        <div x-show="sheet === 'pay'" x-cloak x-transition.opacity @click.self="sheet = null"
            class="fixed inset-0 z-30 flex items-end justify-center bg-black/50 p-5">
            <form method="POST" action="{{ route('profile.update') }}" class="flex w-full max-w-[430px] flex-col gap-3 rounded-[28px] border border-white/30 bg-[#12175C] p-5">
                @csrf
                @method('PATCH')
                <p class="text-[17px] font-semibold">Metode Bayar Utama</p>
                <p class="text-[13px] text-white/65">Dipilih otomatis saat Anda membayar parkir.</p>
                @foreach (['qris' => 'QRIS', 'cash' => 'Tunai', '' => 'Tidak ada, pilih saat bayar'] as $value => $label)
                    <button name="default_payment_method" value="{{ $value }}"
                        class="flex h-[52px] items-center justify-between rounded-[16px] border px-4 text-[15px] font-medium {{ (string) $user->default_payment_method === (string) $value ? 'border-white/70 bg-white/15' : 'border-white/22 bg-white/8' }}">
                        {{ $label }}
                    </button>
                @endforeach
                <x-ui.button variant="social" type="button" @click="sheet = null">Batal</x-ui.button>
            </form>
        </div>
    </div>
</x-layouts.main>