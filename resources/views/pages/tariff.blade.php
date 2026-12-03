@use('App\Support\Fmt')
<x-layouts.main title="Tarif & Informasi" active="home">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <a href="{{ route('beranda') }}" aria-label="Kembali" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="back" /></a>
        <p class="text-[17px] font-semibold">Tarif &amp; Informasi</p>
        <span class="size-[46px]"></span>
    </div>

    @if ($tariff)
        {{-- Tarif Sepeda Motor --}}
        <div class="flex flex-col gap-[14px] rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <div class="flex items-center justify-between">
                <p class="text-[16px] font-semibold">Tarif Sepeda Motor</p>
                <p class="text-[12px] font-medium text-white/60">Per hari</p>
            </div>
            <div class="flex gap-[10px]">
                @foreach ([
                    [Fmt::rupiah($tariff->first_hour_fee), 'jam pertama'],
                    ['+' . Fmt::rupiah($tariff->next_hour_fee), 'tiap jam berikutnya'],
                    [Fmt::rupiah($tariff->daily_max), 'maksimal per hari'],
                ] as [$value, $label])
                    <div class="flex min-w-0 flex-1 flex-col gap-1 rounded-[18px] border border-white/22 bg-white/10 p-3">
                        <p class="whitespace-nowrap text-[15px] font-semibold">{{ $value }}</p>
                        <p class="text-[11px] text-white/60">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
            <p class="text-[11px] text-white/55">
                Dibulatkan ke atas per jam.
                @if ($tariff->free_minutes > 0) Gratis {{ $tariff->free_minutes }} menit pertama. @endif
                @unless ($isFinal) Contoh tarif, sesuaikan dengan aturan kampus. @endunless
            </p>
        </div>

        {{-- Simulasi Biaya --}}
        <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-[18px]"
            x-data="{ sel: 3, sims: @js($simulations) }">
            <p class="text-[16px] font-semibold">Simulasi Biaya</p>
            <p class="text-[12px] text-white/65">Pilih lama parkir untuk melihat estimasi biaya.</p>

            <div class="flex gap-2">
                @foreach ([1, 2, 3, 5, 8] as $h)
                    <button type="button" @click="sel = {{ $h }}"
                        :class="sel === {{ $h }} ? 'bg-white font-semibold text-navy' : 'border border-white/22 bg-white/8 font-medium text-white/80'"
                        class="rounded-full px-[14px] py-[9px] text-[13px] transition">{{ $h }} j</button>
                @endforeach
            </div>

            <div class="flex flex-col gap-0.5 rounded-[20px] border border-white/20 bg-white/8 p-[14px]">
                <p class="text-[12px] text-white/65">Estimasi biaya · <span x-text="sel">3</span> jam</p>
                <p class="text-[34px] font-semibold" x-text="sims[sel].amount">{{ $simulations[3]['amount'] }}</p>
                <p class="text-[12px] text-white/55" x-text="sims[sel].breakdown">{{ $simulations[3]['breakdown'] }}</p>
            </div>
        </div>
    @else
        <div class="rounded-[28px] border border-white/30 bg-white/8 p-[18px] text-[13px] text-white/70">Tarif belum ditetapkan.</div>
    @endif

    {{-- Jam Operasional --}}
    <x-ui.hours-card :hours="$hours" :gate-open="$gateOpen" />

    {{-- Aturan Parkir --}}
    <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
        <p class="text-[16px] font-semibold">Aturan Parkir</p>
        @foreach ($rules as $rule)
            <div class="flex items-start gap-[10px]">
                <span class="flex size-5 shrink-0 items-center justify-center rounded-full border border-[#3ddb99]/55 bg-[#3ddb99]/16 text-[#3ddb99]">
                    <x-icon name="check" style="width:12px;height:12px" />
                </span>
                <p class="flex-1 text-[13px] text-white/85">{{ $rule }}</p>
            </div>
        @endforeach
    </div>

    {{-- Metode Pembayaran --}}
    <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
        <p class="text-[16px] font-semibold">Metode Pembayaran</p>
        @foreach ([
            ['qr', 'QRIS', 'Semua e-wallet dan m-banking. Otomatis lunas, tanpa antre.'],
            ['cash', 'Tunai', $cashNote],
        ] as [$icon, $name, $desc])
            <div class="flex items-start gap-3">
                <span class="flex size-[44px] shrink-0 items-center justify-center rounded-[14px] border border-white/28 bg-white/12"><x-icon :name="$icon" /></span>
                <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                    <p class="text-[14px] font-semibold">{{ $name }}</p>
                    <p class="text-[12px] text-white/65">{{ $desc }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <x-ui.button href="{{ route('billing') }}">Cek Tagihan Saya</x-ui.button>

</x-layouts.main>