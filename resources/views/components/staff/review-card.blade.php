@props(['plate', 'owner', 'meta', 'action', 'photo' => null, 'oldPlate' => null])
<div x-data="{ reject: false }" class="grid gap-4 rounded-[28px] border border-white/30 bg-white/8 p-4 md:grid-cols-[220px_1fr]">
    @if ($photo)
        <a href="{{ $photo }}" target="_blank" class="block aspect-[4/3] overflow-hidden rounded-[18px] border border-white/20 bg-[#050A29]/50">
            <img src="{{ $photo }}" alt="Foto STNK" class="size-full object-cover">
        </a>
    @else
        <div class="flex aspect-[4/3] items-center justify-center rounded-[18px] border border-dashed border-white/25 bg-[#050A29]/40 text-[12px] text-white/45">Tidak ada foto STNK</div>
    @endif

    <div class="flex flex-col gap-3">
        <div>
            @if ($oldPlate)
                <p class="text-[12px] text-white/55">dari <span class="line-through">{{ $oldPlate }}</span> menjadi</p>
            @endif
            <p class="text-[28px] font-semibold leading-tight">{{ $plate }}</p>
            <p class="text-[14px] text-white/70">{{ $owner }}</p>
            <p class="text-[12px] text-white/50">{{ $meta }}</p>
        </div>

        <form method="POST" action="{{ $action }}" class="flex flex-col gap-2">
            @csrf
            <input x-show="reject" x-cloak name="reason" placeholder="Alasan penolakan (wajib)" autocomplete="off"
                class="h-[52px] rounded-[14px] border border-white/22 bg-white/12 px-4 text-[14px] text-white outline-none placeholder:text-white/40">
            <div class="flex gap-2">
                <button name="decision" value="approve" x-show="!reject" class="h-[56px] flex-1 rounded-[16px] bg-[#3ddb99] text-[16px] font-bold text-[#04231a]">Setujui</button>
                <button type="button" x-show="!reject" @click="reject = true" class="h-[56px] flex-1 rounded-[16px] border border-[#FF6B7A]/60 bg-[#FF6B7A]/12 text-[16px] font-semibold text-[#FF9FB0]">Tolak</button>
                <button name="decision" value="reject" x-show="reject" x-cloak class="h-[56px] flex-1 rounded-[16px] bg-[#FF6B7A] text-[16px] font-bold text-white">Kirim Penolakan</button>
                <button type="button" x-show="reject" x-cloak @click="reject = false" class="h-[56px] rounded-[16px] border border-white/25 bg-white/10 px-5 text-[15px] font-medium">Batal</button>
            </div>
        </form>
    </div>
</div>