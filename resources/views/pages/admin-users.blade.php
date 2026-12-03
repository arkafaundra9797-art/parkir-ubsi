@php
    $statusChip = [
        'active' => ['Aktif', '#3ddb99'],
        'pending_approval' => ['Menunggu persetujuan', '#FFC74D'],
        'suspended' => ['Ditangguhkan', '#FF6B7A'],
    ];
    $input = 'h-[52px] rounded-[14px] border border-white/22 bg-white/12 px-4 text-[14px] text-white outline-none placeholder:text-white/40';
@endphp
<x-layouts.admin title="Pengguna" active="users">

    @if (session('temp_password'))
        @php $tp = session('temp_password'); @endphp
        <div class="rounded-[22px] border border-[#FFC74D]/60 bg-[#FFC74D]/12 p-5">
            <p class="text-[14px] font-semibold text-[#FFC74D]">Kata sandi sementara (tampil sekali)</p>
            <p class="mt-1 text-[13px] text-white/75">{{ $tp['email'] }}</p>
            <p class="my-2 font-mono text-[26px] font-semibold tracking-wide">{{ $tp['password'] }}</p>
            <p class="text-[12px] text-white/60">Berikan ke pemilik akun secara aman dan minta menggantinya di Profil → Reset Kata Sandi setelah login pertama.</p>
        </div>
    @endif

    @if ($errors->any())
        <p class="rounded-[16px] border border-[#FF6B7A]/50 bg-[#FF6B7A]/12 px-4 py-3 text-[14px] text-[#FF9FB0]">{{ $errors->first() }}</p>
    @endif

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.users') }}" class="flex flex-wrap gap-2 rounded-[28px] border border-white/30 bg-white/8 p-4">
        <input name="q" value="{{ $q }}" placeholder="Cari nama, email, atau NIM/NIP" autocomplete="off" class="{{ $input }} min-w-[200px] flex-1">
        <select name="role" class="{{ $input }} [color-scheme:dark]">
            <option value="">Semua peran</option>
            @foreach ($roles as $r)
                <option value="{{ $r->value }}" @selected($role === $r->value)>{{ ucfirst($r->value) }}</option>
            @endforeach
        </select>
        <select name="status" class="{{ $input }} [color-scheme:dark]">
            <option value="">Semua status</option>
            @foreach ($statuses as $s)
                <option value="{{ $s->value }}" @selected($status === $s->value)>{{ $statusChip[$s->value][0] }}</option>
            @endforeach
        </select>
        <button class="h-[52px] rounded-[14px] bg-white px-6 text-[15px] font-semibold text-navy">Cari</button>
    </form>

    {{-- Daftar --}}
    @forelse ($users as $u)
        @php [$sText, $sColor] = $statusChip[$u->status->value]; @endphp
        <div x-data="{ open: null }" class="flex flex-col gap-3 rounded-[24px] border border-white/30 bg-white/8 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="truncate text-[17px] font-semibold">{{ $u->name }}</p>
                    <p class="truncate text-[13px] text-white/65">{{ $u->email }} · {{ ucfirst($u->role->value) }} {{ $u->identity_number }}</p>
                    <p class="text-[12px] text-white/45">Terdaftar {{ $u->created_at->translatedFormat('j M Y') }} · Terakhir masuk {{ $u->last_login_at ? $u->last_login_at->translatedFormat('j M, H.i') : 'belum pernah' }}</p>
                </div>
                <span class="inline-flex items-center gap-[6px] rounded-full border px-3 py-1 text-[12px] font-semibold"
                    style="color: {{ $sColor }}; background: {{ $sColor }}29; border-color: {{ $sColor }}8c">{{ $sText }}</span>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($u->status->value === 'pending_approval')
                    <form method="POST" action="{{ route('admin.users.approve', $u) }}">@csrf
                        <button class="h-[48px] rounded-[14px] bg-[#3ddb99] px-5 text-[14px] font-bold text-[#04231a]">Setujui</button>
                    </form>
                    <button type="button" @click="open = open === 'reject' ? null : 'reject'" class="h-[48px] rounded-[14px] border border-[#FF6B7A]/60 bg-[#FF6B7A]/12 px-5 text-[14px] font-semibold text-[#FF9FB0]">Tolak</button>
                @elseif ($u->status->value === 'active')
                    @if ($u->id !== auth()->id())
                        <button type="button" @click="open = open === 'suspend' ? null : 'suspend'" class="h-[48px] rounded-[14px] border border-[#FF6B7A]/60 bg-[#FF6B7A]/12 px-5 text-[14px] font-semibold text-[#FF9FB0]">Tangguhkan</button>
                    @endif
                    <form method="POST" action="{{ route('admin.users.reset-2fa', $u) }}" onsubmit="return confirm('Reset verifikasi dua langkah pengguna ini?')">@csrf
                        <button class="h-[48px] rounded-[14px] border border-white/25 bg-white/10 px-5 text-[14px] font-medium">Reset 2FA</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.users.activate', $u) }}">@csrf
                        <button class="h-[48px] rounded-[14px] bg-white px-5 text-[14px] font-semibold text-navy">Aktifkan Kembali</button>
                    </form>
                @endif
            </div>

            @foreach (['reject' => 'Tolak Pendaftaran', 'suspend' => 'Tangguhkan Akun'] as $action => $label)
                <form x-show="open === '{{ $action }}'" x-cloak method="POST" action="{{ route('admin.users.' . $action, $u) }}" class="flex flex-col gap-2 sm:flex-row">
                    @csrf
                    <input name="reason" placeholder="Alasan (wajib, dikirim ke pengguna)" autocomplete="off" class="{{ $input }} min-w-0 flex-1">
                    <button class="h-[52px] rounded-[14px] bg-[#FF6B7A] px-6 text-[14px] font-bold text-white">{{ $label }}</button>
                </form>
            @endforeach
        </div>
    @empty
        <p class="rounded-[24px] border border-white/20 bg-white/6 py-8 text-center text-[14px] text-white/55">Tidak ada pengguna yang cocok.</p>
    @endforelse

    <div class="flex items-center justify-between">
        @if ($users->previousPageUrl())
            <a href="{{ $users->previousPageUrl() }}" class="h-[44px] rounded-[14px] border border-white/25 bg-white/10 px-5 text-[14px] font-medium leading-[44px]">← Sebelumnya</a>
        @else <span></span> @endif
        @if ($users->nextPageUrl())
            <a href="{{ $users->nextPageUrl() }}" class="h-[44px] rounded-[14px] border border-white/25 bg-white/10 px-5 text-[14px] font-medium leading-[44px]">Berikutnya →</a>
        @endif
    </div>

    {{-- Buat akun petugas / admin --}}
    <form method="POST" action="{{ route('admin.users.store') }}" class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-5">
        @csrf
        <p class="text-[18px] font-semibold">Buat Akun Petugas / Admin</p>
        <div class="grid gap-2 md:grid-cols-2">
            <input name="name" value="{{ old('name') }}" placeholder="Nama lengkap" class="{{ $input }}">
            <input name="email" type="email" value="{{ old('email') }}" placeholder="Email" class="{{ $input }}">
            <select name="role" class="{{ $input }} [color-scheme:dark]">
                <option value="petugas" @selected(old('role') === 'petugas')>Petugas</option>
                <option value="admin" @selected(old('role') === 'admin')>Admin</option>
            </select>
            <input name="identity_number" value="{{ old('identity_number') }}" placeholder="ID pegawai" class="{{ $input }}">
        </div>
        <p class="text-[12px] text-white/55">Kata sandi sementara dibuat otomatis dan ditampilkan sekali setelah akun dibuat.</p>
        <button class="h-[52px] self-start rounded-[14px] bg-white px-6 text-[15px] font-semibold text-navy">Buat Akun</button>
    </form>

</x-layouts.admin>