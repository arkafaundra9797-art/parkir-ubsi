<x-layouts.main title="Reset Kata Sandi" :nav="false">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <a href="{{ route('profile') }}" aria-label="Kembali" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="back" /></a>
        <p class="text-[17px] font-semibold">Reset Kata Sandi</p>
        <span class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="help" /></span>
    </div>

    <p class="text-[13px] text-white/65">Buat kata sandi baru yang kuat. Anda tetap masuk di perangkat ini setelah diperbarui.</p>

    <form method="POST" action="{{ route('password.change.update') }}" novalidate class="flex flex-col gap-[18px]"
        x-data="{
            pw: '',
            get c() {
                return [
                    this.pw.length >= 8,
                    /\p{Lu}/u.test(this.pw) && /\p{Ll}/u.test(this.pw),
                    /\d/.test(this.pw),
                    /[^\p{L}\d]/u.test(this.pw),
                ];
            },
            get score() { return this.c.filter(Boolean).length; },
            get tone() { return this.score >= 3 ? '#3ddb99' : (this.score === 2 ? '#FFC74D' : '#FF6B7A'); },
            get label() { return ['', 'Lemah', 'Cukup', 'Kuat', 'Sangat kuat'][this.score]; },
        }">
        @csrf
        @method('PUT')

        {{-- Form sandi --}}
        <div class="flex flex-col gap-4 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <x-ui.input label="Kata sandi saat ini" icon="lock" type="password" name="current_password"
                placeholder="Masukkan kata sandi saat ini" autocomplete="current-password" :error="$errors->first('current_password')" />

            <div class="flex flex-col gap-2">
                <x-ui.input label="Kata sandi baru" icon="lock" type="password" name="password" x-model="pw"
                    placeholder="Masukkan kata sandi baru" autocomplete="new-password" :error="$errors->first('password')" />

                {{-- Kekuatan --}}
                <div class="flex items-center gap-[6px]">
                    @foreach ([0, 1, 2, 3] as $i)
                        <span class="h-[4px] min-w-px flex-1 rounded-[2px] bg-white/15"
                            :style="score > {{ $i }} ? 'background:' + tone : ''"></span>
                    @endforeach
                    <span class="w-[72px] shrink-0 text-right text-[12px] font-semibold" x-text="pw.length ? label : ''" :style="'color:' + tone"></span>
                </div>
            </div>

            <x-ui.input label="Konfirmasi kata sandi baru" icon="lock" type="password" name="password_confirmation"
                placeholder="Ulangi kata sandi baru" autocomplete="new-password" />
        </div>

        {{-- Syarat --}}
        <div class="flex flex-col gap-[10px] rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <p class="text-[14px] font-semibold">Syarat Kata Sandi</p>
            @foreach ([['Minimal 8 karakter', 0], ['Huruf besar dan kecil', 1], ['Mengandung angka', 2], ['Mengandung simbol (!@#)', 3]] as [$label, $i])
                <div class="flex items-center gap-[10px]">
                    <span class="flex size-5 shrink-0 items-center justify-center rounded-full border"
                        :class="c[{{ $i }}] ? 'border-[#3ddb99]/60 bg-[#3ddb99]/20 text-[#3ddb99]' : 'border-white/25 bg-white/8 text-transparent'">
                        <x-icon name="check" style="width:12px;height:12px" />
                    </span>
                    <span class="text-[13px]" :class="c[{{ $i }}] ? 'text-white/90' : 'text-white/55'">{{ $label }}</span>
                </div>
            @endforeach
        </div>

        <x-ui.button type="submit">Perbarui Kata Sandi</x-ui.button>
    </form>

    {{-- Reset via email --}}
    @if (session('dev_link'))
        <p class="rounded-[12px] border border-warn/40 bg-warn/10 px-3 py-2 text-[12px] text-warn">
            Mode pengembangan: <a href="{{ session('dev_link') }}" class="underline">klik di sini untuk membuka tautan reset</a>
        </p>
    @endif

    <form method="POST" action="{{ route('password.change.link') }}" class="flex items-center gap-3 rounded-[28px] border border-white/30 bg-white/8 p-4">
        @csrf
        <span class="flex size-[42px] shrink-0 items-center justify-center rounded-[14px] border border-white/28 bg-white/12"><x-icon name="mail" /></span>
        <div class="flex min-w-0 flex-1 flex-col gap-0.5">
            <p class="text-[14px] font-semibold">Lupa kata sandi saat ini?</p>
            <p class="text-[12px] text-white/60">Kirim tautan reset ke {{ $email }} · berlaku 30 menit</p>
        </div>
        <button type="submit" class="shrink-0 rounded-full border border-white/30 bg-white/14 px-[14px] py-2 text-[13px] font-semibold">Kirim</button>
    </form>

</x-layouts.main>