<x-layouts.app title="Lupa Kata Sandi">
    <x-ui.glass-card class="mt-[84px]">
        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-[14px]" novalidate>
            @csrf

            <div class="flex flex-col items-center gap-2 text-center">
                <img src="{{ asset('images/logo-ubsi.png') }}" alt="Logo UBSI" class="size-[72px] rounded-[20px] object-cover">
                <h1 class="text-[26px] font-semibold">Lupa Kata Sandi?</h1>
                <p class="text-[14px] text-white/70">Masukkan email kampus Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>
            </div>

            <x-ui.input label="Email" icon="mail" type="email" name="email" :value="old('email')"
                placeholder="nama@bsi.ac.id" autocomplete="email" :error="$errors->first('email')" />

            <x-ui.button type="submit">Kirim Tautan Reset</x-ui.button>

            <a href="{{ route('login') }}" class="flex items-center justify-center gap-[6px] text-[13px] font-semibold">
                <x-icon name="back" class="size-4" /> Kembali ke Masuk
            </a>
        </form>
    </x-ui.glass-card>

    <p class="mt-10 text-center text-[12px] text-white/50">© 2026 Parkir UBSI</p>
</x-layouts.app>