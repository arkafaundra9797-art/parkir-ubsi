<x-layouts.app title="Cek Email">
    <x-ui.glass-card class="mt-[84px] flex flex-col gap-[14px]"
        x-data="{ sisa: 45 }" x-init="setInterval(() => { if (sisa > 0) sisa-- }, 1000)">

        <div class="flex flex-col items-center gap-2 text-center">
            <div class="flex size-[104px] items-center justify-center">
                <div class="flex size-[76px] items-center justify-center rounded-full border-2 border-[#6ED4F0]/60 bg-[#6ED4F0]/15 shadow-[0_0_32px_rgba(110,212,240,0.5)]">
                    <x-icon name="mail" style="width:32px;height:32px" class="text-white" />
                </div>
            </div>
            <h1 class="text-[26px] font-semibold">Cek Email Anda</h1>
            <p class="text-[14px] text-white/70">Tautan reset telah dikirim ke {{ $email }}. Tautan berlaku 30 menit.</p>
        </div>

        @if (session('status'))
            <p class="rounded-[12px] border border-ok/40 bg-ok/10 px-3 py-2 text-[13px] text-ok">{{ session('status') }}</p>
        @endif
        @if (session('dev_link'))
            <p class="rounded-[12px] border border-warn/40 bg-warn/10 px-3 py-2 text-[12px] text-warn">
                Mode pengembangan: <a href="{{ session('dev_link') }}" class="underline">klik di sini untuk membuka tautan reset</a>
            </p>
        @endif

        <div class="flex items-start gap-[10px] rounded-[20px] border border-[#6ED4F0]/35 bg-[#6ED4F0]/10 p-[14px]">
            <x-icon name="info" class="text-white" />
            <p class="flex-1 text-[12px] text-white/80">
                Tidak menerima email? Periksa folder spam
                <span x-text="sisa > 0 ? 'atau kirim ulang dalam 00:' + String(sisa).padStart(2, '0') : 'lalu kirim ulang tautannya'">atau kirim ulang dalam 00:45</span>.
            </p>
        </div>

        <x-ui.button href="{{ route('login') }}">Kembali ke Masuk</x-ui.button>

        <form method="POST" action="{{ route('password.resend') }}">
            @csrf
            <x-ui.button variant="social" type="submit" class="disabled:opacity-60" disabled ::disabled="sisa > 0">Kirim Ulang</x-ui.button>
        </form>
    </x-ui.glass-card>

    <p class="mt-10 text-center text-[12px] text-white/50">© 2026 Parkir UBSI</p>
</x-layouts.app>