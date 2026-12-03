@use('App\Support\Plate')
@php
    $editing = $vehicle !== null;
    $action = $editing ? route('vehicles.update', $vehicle) : route('vehicles.store');
    $plateError = $errors->first('plate_number') ?: $errors->first('plate_normalized');
@endphp
<x-layouts.main :title="$editing ? 'Ubah Plat Nomor' : 'Tambah Kendaraan'" :nav="false">
    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" novalidate
        class="flex flex-col gap-[18px]" x-data="plateForm(@js(old('plate_number', '')))">
        @csrf
        @if ($editing) @method('PUT') @endif

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <a href="{{ route('beranda') }}" aria-label="Kembali" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="back" /></a>
            <p class="text-[17px] font-semibold">{{ $editing ? 'Ubah Plat Nomor' : 'Tambah Kendaraan' }}</p>
            <span class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="help" /></span>
        </div>

        {{-- Pratinjau plat --}}
        <div class="flex flex-col items-center gap-3 rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            <p class="text-[13px] font-medium text-white/70">{{ $editing ? 'Pratinjau plat baru' : 'Pratinjau plat' }}</p>
            <div class="flex flex-col items-center gap-0.5 rounded-[14px] border-[3px] border-white/90 bg-navy px-[18px] py-[10px]">
                <p class="text-[34px] font-semibold tracking-[2px]" x-text="preview">B 1234 ABC</p>
                <p class="text-[11px] font-medium text-white/70">{{ now()->format('m · y') }}</p>
            </div>
        </div>

        {{-- Form plat --}}
        <div class="flex flex-col gap-[14px] rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
            @if ($editing)
                <div class="flex flex-col gap-2">
                    <p class="text-[14px] font-medium text-white/95">Kendaraan yang diubah</p>
                    <div class="flex items-center gap-3 rounded-[16px] border border-white/22 bg-white/10 p-[10px]">
                        <span class="flex size-[40px] shrink-0 items-center justify-center rounded-[12px] border border-white/28 bg-white/12"><x-icon name="bike" /></span>
                        <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                            <p class="text-[15px] font-semibold">{{ Plate::format($vehicle->plate_normalized) }}</p>
                            <p class="text-[12px] text-white/60">{{ $vehicle->is_primary ? 'Utama · ' : '' }}Sepeda motor</p>
                        </div>
                        <x-icon name="chev" />
                    </div>
                </div>
            @endif

            <div class="flex flex-col gap-2">
                <x-ui.input :label="$editing ? 'Plat nomor baru' : 'Plat nomor'" icon="bike" name="plate_number"
                    x-model="plate" @input="plate = plate.toUpperCase()" class="uppercase"
                    placeholder="B 1234 ABC" autocomplete="off" :error="$plateError" />
                <p class="text-[11px] text-white/55">Format: kode wilayah, angka, huruf seri. Contoh: B 1234 ABC</p>
            </div>

            <div class="flex flex-col gap-2">
                <p class="text-[14px] font-medium text-white/95">Jenis kendaraan</p>
                <div>
                    <span class="inline-flex rounded-full bg-white px-4 py-[9px] text-[13px] font-semibold text-navy">Sepeda motor</span>
                    <input type="hidden" name="vehicle_type" value="motor">
                </div>
            </div>
        </div>

        {{-- Unggah STNK --}}
        <div class="flex flex-col gap-2">
            <label class="flex cursor-pointer items-center gap-3 rounded-[20px] border border-dashed border-white/30 bg-white/5 p-4">
                <span class="flex size-[42px] shrink-0 items-center justify-center rounded-[14px] border border-white/28 bg-white/12"><x-icon name="upload" /></span>
                <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                    <span class="truncate text-[14px] font-medium" x-text="file || 'Unggah foto STNK'">Unggah foto STNK</span>
                    <span class="text-[12px] text-white/60">Opsional · JPG/PNG maks 5 MB</span>
                </span>
                <input type="file" name="stnk" accept="image/png,image/jpeg" class="hidden"
                    @change="file = $event.target.files[0] ? $event.target.files[0].name : ''">
            </label>
            @error('stnk')
                <p class="text-[12px] text-[#FF9FB0]">{{ $message }}</p>
            @enderror
        </div>

        {{-- Info --}}
        <div class="flex items-start gap-[10px] rounded-[20px] border border-[#6ED4F0]/35 bg-[#6ED4F0]/10 p-[14px]">
            <x-icon name="info" class="text-white" />
            <p class="flex-1 text-[12px] text-white/80">
                @if ($editing)
                    Perubahan diverifikasi petugas paling lama 1×24 jam. Tiket parkir yang sedang aktif tidak terpengaruh.
                @else
                    Kendaraan baru diverifikasi petugas paling lama 1×24 jam. Anda tetap dapat parkir sambil menunggu.
                @endif
            </p>
        </div>

        <x-ui.button type="submit">{{ $editing ? 'Simpan Perubahan' : 'Simpan Kendaraan' }}</x-ui.button>
        <x-ui.button variant="social" href="{{ route('beranda') }}">Batal</x-ui.button>
    </form>
</x-layouts.main>