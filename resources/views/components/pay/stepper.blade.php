@props(['current' => 2])
@php $labels = [1 => 'Cek Tagihan', 2 => 'Bayar', 3 => 'Keluar']; @endphp
<div class="flex w-full items-center">
    @foreach ($labels as $n => $label)
        @if ($n > 1)
            <span class="h-[1.5px] min-w-px flex-1 {{ $n <= $current ? 'bg-[#3ddb99]/60' : 'bg-white/20' }}"></span>
        @endif

        @if ($n < $current)
            <span class="flex shrink-0 items-center gap-2 rounded-full border border-[#3ddb99]/50 bg-[#3ddb99]/16 px-3 py-2 text-[12px] font-semibold">
                <x-icon name="check" style="width:14px;height:14px" class="text-[#3ddb99]" />{{ $label }}
            </span>
        @elseif ($n === $current)
            <span class="shrink-0 whitespace-pre rounded-full bg-white px-3 py-2 text-[12px] font-semibold text-navy">{{ $n }}  {{ $label }}</span>
        @else
            <span class="shrink-0 whitespace-pre rounded-full border border-white/20 bg-white/8 px-3 py-2 text-[12px] font-medium text-white/60">{{ $n }}  {{ $label }}</span>
        @endif
    @endforeach
</div>