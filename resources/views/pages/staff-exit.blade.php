<x-layouts.staff title="Scan Keluar" active="exit">
    <div x-data="staffScan(@js(['mode' => 'exit', 'url' => route('staff.exit.scan'), 'csrf' => csrf_token()]))"
        class="grid gap-5 md:grid-cols-2">

        {{-- Pemindai --}}
        <div class="flex flex-col gap-4 rounded-[28px] border border-white/30 bg-white/8 p-5">
            <p class="text-[18px] font-semibold">Scan QR Keluar</p>

            <div class="relative aspect-square w-full max-w-[360px] self-center overflow-hidden rounded-[28px] border border-white/20 bg-[#050A29]/50">
                <video x-ref="video" playsinline muted class="absolute inset-0 size-full object-cover" :class="camera === 'on' ? '' : 'hidden'"></video>
                <span x-show="camera !== 'on'" class="absolute inset-0 flex items-center justify-center text-white/35">
                    <x-icon name="qr" style="width:96px;height:96px" />
                </span>
                <span class="absolute left-4 top-4 size-10 rounded-tl-[16px] border-l-4 border-t-4 border-white"></span>
                <span class="absolute right-4 top-4 size-10 rounded-tr-[16px] border-r-4 border-t-4 border-white"></span>
                <span class="absolute bottom-4 left-4 size-10 rounded-bl-[16px] border-b-4 border-l-4 border-white"></span>
                <span class="absolute bottom-4 right-4 size-10 rounded-br-[16px] border-b-4 border-r-4 border-white"></span>
            </div>

            <p x-show="camera !== 'on'" x-cloak class="text-center text-[12px] text-white/60">Kamera tidak aktif. Pakai USB scanner atau tempel isi QR di bawah.</p>

            <div class="flex gap-2">
                <input x-ref="field" x-model="manual" @keydown.enter.prevent="submitManual()" autocomplete="off"
                    placeholder="Arahkan USB scanner, atau tempel isi QR lalu Enter"
                    class="h-[56px] min-w-0 flex-1 rounded-[16px] border border-white/22 bg-white/12 px-4 text-[14px] text-white outline-none placeholder:text-white/45">
                <button type="button" @click="submitManual()" class="h-[56px] shrink-0 rounded-[16px] bg-white px-6 text-[15px] font-semibold text-navy">Cek</button>
            </div>
        </div>

        {{-- Hasil --}}
        <div class="flex min-h-[340px] flex-col items-center justify-center gap-3 rounded-[28px] border p-6 text-center transition"
            :class="result ? (result.ok ? 'border-[#3ddb99]/60 bg-[#3ddb99]/15' : 'border-[#FF6B7A]/60 bg-[#FF6B7A]/15') : 'border-white/30 bg-white/8'">

            <template x-if="!result">
                <div class="flex flex-col items-center gap-2 text-white/55">
                    <p class="text-[20px] font-semibold">Siap memindai</p>
                    <p class="text-[13px]">Hasil validasi tampil di sini.</p>
                </div>
            </template>

            <template x-if="result && result.ok">
                <div class="flex flex-col items-center gap-3">
                    <p class="text-[34px] font-bold tracking-wide text-[#3ddb99]">GERBANG DIBUKA</p>
                    <p class="text-[44px] font-semibold leading-none" x-text="result.plate"></p>
                    <p class="text-[18px] text-white/80">Durasi <span class="font-semibold" x-text="result.duration"></span></p>
                    <p class="text-[18px] text-white/80">Total <span class="font-semibold" x-text="result.total"></span></p>
                </div>
            </template>

            <template x-if="result && !result.ok">
                <div class="flex flex-col items-center gap-3">
                    <p class="text-[34px] font-bold tracking-wide text-[#FF6B7A]">DITOLAK</p>
                    <p class="max-w-[320px] text-[18px] font-medium" x-text="result.message"></p>
                </div>
            </template>
        </div>
    </div>
</x-layouts.staff>