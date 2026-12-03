@php $exiting = isset($exitSession) && $exitSession; @endphp
<x-layouts.main :title="$exiting ? 'Scan QR Keluar' : 'Scan QR Masuk'" :nav="false">
    <div x-data="entryScanner({ url: @js(route('entry.store')), csrf: @js(csrf_token()) })"
        class="flex min-h-[calc(100dvh-100px)] flex-col justify-between gap-6">

        {{-- Top bar --}}
        <div class="flex items-center justify-between">
            <a href="{{ $exiting ? route('exit.show', $exitSession) : route('beranda') }}" aria-label="Kembali" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="back" /></a>
            <p class="text-[17px] font-semibold">{{ $exiting ? 'Scan QR Keluar' : 'Scan QR Masuk' }}</p>
            <button type="button" x-show="torchOk" x-cloak @click="toggleTorch()" aria-label="Senter"
                :class="torchOn ? 'bg-white/30' : 'bg-white/10'"
                class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25"><x-icon name="flash" /></button>
            <span x-show="!torchOk" class="size-[46px]"></span>
        </div>

        {{-- Pemindai --}}
        <div class="flex flex-col items-center gap-[22px]">
            @if ($exiting)
                <div class="flex items-center gap-[10px] rounded-full border border-[#3ddb99]/50 bg-[#3ddb99]/14 px-3 py-[6px]">
                    <span class="size-[6px] rounded-full bg-[#3ddb99]"></span>
                    <p class="text-[13px] font-medium text-white/90">Lunas · {{ $exitSession->plate_snapshot }} · keluar sebelum {{ $exitSession->exit_deadline_at->format('H.i') }} WIB</p>
                </div>
            @else
                <div class="flex items-center gap-[10px] rounded-full border border-white/25 bg-white/10 px-2 py-[6px]">
                    <x-ui.chip-status :status="$main['status']" />
                    <p class="text-[13px] font-medium text-white/85">{{ $main['free'] }} slot tersedia · {{ $main['name'] }}</p>
                </div>
            @endif

            <div class="relative size-[272px] overflow-hidden rounded-[36px] border border-white/18 bg-[#050A29]/35">
                <video x-ref="video" playsinline muted class="absolute inset-0 size-full object-cover" :class="camera === 'on' ? '' : 'hidden'"></video>
                <span class="absolute left-[22px] top-[22px] size-[52px] rounded-tl-[22px] border-l-4 border-t-4 border-white"></span>
                <span class="absolute right-[22px] top-[22px] size-[52px] rounded-tr-[22px] border-r-4 border-t-4 border-white"></span>
                <span class="absolute bottom-[22px] left-[22px] size-[52px] rounded-bl-[22px] border-b-4 border-l-4 border-white"></span>
                <span class="absolute bottom-[22px] right-[22px] size-[52px] rounded-br-[22px] border-b-4 border-r-4 border-white"></span>
                <span x-show="camera !== 'on'" class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 text-white/40">
                    <x-icon name="qr" style="width:84px;height:84px" />
                </span>
                <span class="scan-line absolute left-[35px] top-[36px] h-[3px] w-[200px] rounded-[2px] bg-[#6ED4F0] shadow-[0_0_12px_2px_rgba(110,212,240,0.9)]"></span>
            </div>

            <div class="flex w-[310px] flex-col items-center gap-2 text-center">
                <p class="text-[20px] font-semibold">Arahkan kamera ke QR di gerbang {{ $exiting ? 'keluar' : 'masuk' }}</p>
                <p class="text-[13px] text-white/65">Pastikan kode terlihat jelas dan berada di dalam bingkai.</p>
            </div>

            @if (! $exiting && $main['status'] === \App\Enums\AvailabilityStatus::Penuh)
                <p class="rounded-[16px] border border-[#FF9FB0]/40 bg-[#FF9FB0]/10 px-4 py-3 text-center text-[13px] text-[#FF9FB0]">Blok penuh. Masuk terkunci sementara.</p>
            @endif

            <p x-show="camera === 'denied' || camera === 'unsupported'" x-cloak class="px-4 text-center text-[12px] text-white/70">
                Kamera tidak dapat dibuka. Gunakan kode manual dari papan QR di gerbang {{ $exiting ? 'keluar' : 'masuk' }}.
            </p>
            <p x-show="error" x-cloak x-text="error" class="rounded-[16px] border border-[#FF9FB0]/40 bg-[#FF9FB0]/10 px-4 py-3 text-center text-[13px] text-[#FF9FB0]"></p>
        </div>

        {{-- Kode manual --}}
        <div class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-4">
            <button type="button" @click="manual = true" class="flex h-[52px] w-full items-center justify-center gap-2 rounded-[16px] border border-white/28 bg-white/10 text-[15px] font-medium">
                <x-icon name="qr" /> Masukkan kode manual
            </button>
            <p class="text-center text-[11px] text-white/55">
                @if ($exiting)
                    Setelah QR gerbang keluar terbaca, sesi Anda selesai dan slot dibebaskan. Anda bisa langsung scan masuk lagi.
                @else
                    Masuk hanya dapat diproses saat slot tersedia. Tiket digital aktif setelah QR terbaca.
                @endif
            </p>
        </div>

        {{-- Sheet kode manual --}}
        <div x-show="manual" x-cloak x-transition.opacity @click.self="manual = false"
            class="fixed inset-0 z-30 flex items-end justify-center bg-black/50 p-5">
            <div class="flex w-full max-w-[430px] flex-col gap-3 rounded-[28px] border border-white/30 bg-[#12175C] p-5">
                <p class="text-[17px] font-semibold">Masukkan kode manual</p>
                <p class="text-[13px] text-white/65">Kode 6 digit tercetak pada papan QR di gerbang {{ $exiting ? 'keluar' : 'masuk' }}.</p>
                <input x-model="code" inputmode="numeric" maxlength="6" placeholder="000000" autocomplete="off"
                    class="h-[56px] rounded-[16px] border border-white/22 bg-white/12 text-center text-[26px] font-semibold tracking-[8px] outline-none placeholder:text-white/30">
                <p x-show="error" x-cloak x-text="error" class="text-center text-[12px] text-[#FF9FB0]"></p>
                <x-ui.button type="button" class="disabled:opacity-60" @click="submit({ manual_code: code })" ::disabled="code.length !== 6 || busy">{{ $exiting ? 'Keluar' : 'Masuk' }}</x-ui.button>
                <x-ui.button variant="social" type="button" @click="manual = false">Batal</x-ui.button>
            </div>
        </div>

        {{-- Sheet pemilih kendaraan --}}
        <div x-show="picker" x-cloak x-transition.opacity class="fixed inset-0 z-30 flex items-end justify-center bg-black/50 p-5">
            <div class="flex w-full max-w-[430px] flex-col gap-3 rounded-[28px] border border-white/30 bg-[#12175C] p-5">
                <p class="text-[17px] font-semibold">Pilih kendaraan</p>
                <template x-for="v in vehicles" :key="v.id">
                    <label class="flex cursor-pointer items-center gap-3 rounded-[16px] border p-3"
                        :class="vehicleId === v.id ? 'border-white/70 bg-white/15' : 'border-white/22 bg-white/8'">
                        <input type="radio" class="hidden" :value="v.id" x-model="vehicleId">
                        <span class="flex min-w-0 flex-1 flex-col">
                            <span class="text-[15px] font-semibold" x-text="v.plate"></span>
                            <span class="text-[12px] text-white/60" x-text="(v.primary ? 'Utama' : 'Cadangan') + (v.status === 'pending' ? ' · Menunggu verifikasi' : '')"></span>
                        </span>
                    </label>
                </template>
                <x-ui.button type="button" @click="picker = false; submit(pending)">Lanjutkan</x-ui.button>
            </div>
        </div>
    </div>
</x-layouts.main>