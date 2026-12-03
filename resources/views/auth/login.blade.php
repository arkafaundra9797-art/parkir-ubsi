<x-layouts.app title="Masuk">
    <x-ui.glass-card class="mt-[84px]">
        <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-[14px]" novalidate>
            @csrf

            <div class="flex flex-col items-center gap-2 text-center">
                <img src="{{ asset('images/logo-ubsi.png') }}" alt="Logo UBSI" class="size-[72px] rounded-[20px] object-cover">
                <h1 class="text-[26px] font-semibold">Selamat Datang Kembali</h1>
                <p class="text-[14px] text-white/70">Masuk untuk mencari, memesan, dan membayar parkir di area kampus UBSI.</p>
            </div>

            @if (session('status'))
                <p class="rounded-[12px] border border-ok/40 bg-ok/10 px-3 py-2 text-[13px] text-ok">{{ session('status') }}</p>
            @endif
            @if (session('dev_link'))
                <p class="rounded-[12px] border border-warn/40 bg-warn/10 px-3 py-2 text-[12px] text-warn">
                    Mode pengembangan: <a href="{{ session('dev_link') }}" class="underline">klik di sini untuk verifikasi email</a>
                </p>
            @endif

            <x-ui.button variant="social" title="Segera hadir">
                <svg class="size-[22px]" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                    <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                    <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                    <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                </svg>
                Lanjutkan dengan Google
            </x-ui.button>

            <div class="flex items-center gap-3">
                <span class="h-px flex-1 bg-white/30"></span>
                <span class="text-[13px] text-white/85">atau masuk dengan email</span>
                <span class="h-px flex-1 bg-white/30"></span>
            </div>

            <x-ui.input label="Email" icon="mail" type="email" name="email" :value="old('email')"
                placeholder="nama@email.com" autocomplete="email" :error="$errors->first('email')" />

            <x-ui.input label="Kata Sandi" icon="lock" type="password" name="password"
                placeholder="Masukkan kata sandi" autocomplete="current-password" :error="$errors->first('password')" />

            <div class="flex items-center justify-between text-[13px]">
                <x-ui.checkbox name="remember" label="Ingat saya" />
                <a href="{{ route('password.request') }}" class="text-white/95 underline">Lupa kata sandi?</a>
            </div>

            <x-ui.button type="submit">Masuk</x-ui.button>

            <p class="flex justify-center gap-1 text-[13px]">
                <span class="text-white/65">Belum punya akun?</span>
                <a href="{{ route('register') }}" class="font-semibold underline">Daftar sekarang</a>
            </p>
        </form>
    </x-ui.glass-card>

    <p class="mt-10 text-center text-[12px] text-white/50">© 2026 Parkir UBSI</p>
</x-layouts.app>