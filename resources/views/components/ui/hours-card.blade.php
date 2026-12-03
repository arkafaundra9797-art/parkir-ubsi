@props(['hours', 'gateOpen'])
@php $gc = $gateOpen ? '#3ddb99' : '#FF6B7A'; @endphp
<div class="flex flex-col gap-[6px] rounded-[28px] border border-white/30 bg-white/8 p-[18px]">
    <div class="flex items-center justify-between">
        <p class="text-[16px] font-semibold">Jam Operasional</p>
        <span class="rounded-full border px-[10px] py-[5px] text-[12px] font-semibold"
            style="color: {{ $gc }}; background: {{ $gc }}29; border-color: {{ $gc }}8c">{{ $gateOpen ? 'Gerbang buka' : 'Gerbang tutup' }}</span>
    </div>
    @foreach ($hours as $h)
        <div class="flex items-center justify-between {{ $h['today'] ? 'rounded-[14px] bg-white/10 px-3 py-[10px] font-semibold' : 'py-[10px]' }}">
            <span class="text-[14px] {{ $h['today'] ? '' : 'text-white/80' }}">{{ $h['label'] }}@if ($h['today']) · hari ini @endif</span>
            <span class="text-[15px] font-semibold {{ $h['closed'] && ! $h['today'] ? 'text-white/60' : '' }}">{{ $h['time'] }}</span>
        </div>
    @endforeach
</div>