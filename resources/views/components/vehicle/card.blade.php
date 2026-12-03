@props(['vehicle'])
@php
    $note = ['pending' => ' · Menunggu verifikasi', 'rejected' => ' · Ditolak'][$vehicle->verification_status->value] ?? '';
@endphp
<div class="flex items-center gap-3 rounded-[20px] border border-white/22 bg-white/10 p-[14px]">
    <span class="flex size-[44px] shrink-0 items-center justify-center rounded-[14px] border border-white/22 bg-white/10"><x-icon name="bike" /></span>
    <div class="flex min-w-0 flex-1 flex-col gap-0.5">
        <p class="truncate text-[17px] font-semibold">{{ $vehicle->plate_number }}</p>
        <p class="truncate text-[12px] text-white/60">Sepeda motor{{ $note }}</p>
    </div>
    @if ($vehicle->is_primary)
        <span class="shrink-0 rounded-full border border-[#8C9EFF]/70 bg-[#4A5CFF]/25 px-[10px] py-1 text-[11px] font-semibold">Utama</span>
    @else
        <form method="POST" action="{{ route('vehicles.primary', $vehicle) }}" class="shrink-0">
            @csrf
            <button class="rounded-full border border-white/25 bg-white/8 px-[10px] py-1 text-[11px] font-medium text-white/75">Jadikan utama</button>
        </form>
    @endif
    <a href="{{ route('vehicles.edit', $vehicle) }}" aria-label="Ubah plat" class="flex size-[40px] shrink-0 items-center justify-center rounded-[14px] border border-white/28 bg-white/12"><x-icon name="edit" /></a>
</div>