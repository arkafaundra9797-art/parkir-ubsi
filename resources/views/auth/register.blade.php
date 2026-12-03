<x-layouts.app title="Daftar">
    <x-ui.glass-card class="mt-[84px]">
        <form method="POST" action="{{ route('register') }}" novalidate class="flex flex-col gap-[14px]"
            x-data="{
                role: '{{ old('role', 'mahasiswa') }}',
                labels: { mahasiswa: 'NIM', dosen: 'NIDN', staff: 'NIP' },
                hints: { mahasiswa: 'Contoh: 19251274', dosen: 'Contoh: 0412345678', staff: 'Contoh: 1234567890' },
            }">
            @csrf

            <div class="flex flex-col items-center gap-2 text-center">
                <img src="{{ asset('images/logo-ubsi.png') }}" alt="Logo UBSI" class="size-[72px] rounded-[20px] object-cover">
                <h1 class="text-[26px] font-semibold">Buat Akun Baru</h1>
                <p class="text-[14px] text-white/70">Daftar untuk mencari, memesan, dan membayar parkir di kampus UBSI.</p>
            </div>

            {{-- Pemilih peran (tambahan T1, tidak ada di Figma) --}}
            <div class="flex flex-col gap-2">
                <span class="text-[14px] font-medium text-white/95">Daftar sebagai</span>
                <div class="flex h-[44px] gap-1 rounded-[16px] border border-white/22 bg-white/12 p-1">
                    @foreach (['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen', 'staff' => 'Staff'] as $value => $text)
                        <button type="button" @click="role = '{{ $value }}'"
                            :class="role === '{{ $value }}' ? 'bg-white font-semibold text-navy' : 'text-white/80'"
                            class="flex-1 rounded-[12px] text-[14px] transition">{{ $text }}</button>
                    @endforeach
                </div>
                <input type="hidden" name="role" :value="role" value="{{ old('role', 'mahasiswa') }}">
                <p x-show="role !== 'mahasiswa'" x-cloak class="text-[12px] text-white/70">
                    Akun dosen dan staff perlu disetujui admin sebelum bisa dipakai.
                </p>
            </div>

            <x-ui.input label="Nama Lengkap" icon="user" name="name" :value="old('name')"
                placeholder="Nama sesuai KTM" autocomplete="name" :error="$errors->first('name')" />

            <x-ui.input label="NIM" label-bind="labels[role]" icon="card" name="identity_number"
                :value="old('identity_number')" placeholder="Contoh: 19251274" ::placeholder="hints[role]"
                inputmode="numeric" :error="$errors->first('identity_number')" />

            <x-ui.input label="Email Kampus" icon="mail" type="email" name="email" :value="old('email')"
                placeholder="nama@bsi.ac.id" autocomplete="email" :error="$errors->first('email')" />

            <x-ui.input label="Kata Sandi" icon="lock" type="password" name="password"
                placeholder="Minimal 8 karakter" autocomplete="new-password" :error="$errors->first('password')" />

            <div class="flex flex-col gap-2">
                <x-ui.checkbox name="terms" value="1" label="Saya setuju dengan Syarat & Privasi" :checked="(bool) old('terms')" />
                @error('terms')
                    <p class="text-[12px] text-[#FF9FB0]">{{ $message }}</p>
                @enderror
            </div>

            <x-ui.button type="submit">Daftar</x-ui.button>

            <p class="flex items-center justify-center gap-1 text-[13px]">
                <span class="text-white/65">Sudah punya akun?</span>
                <a href="{{ route('login') }}" class="font-semibold underline">Masuk</a>
            </p>
        </form>
    </x-ui.glass-card>

    <p class="mt-10 text-center text-[12px] text-white/50">© 2026 Parkir UBSI</p>
</x-layouts.app>