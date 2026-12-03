@props(['icon', 'title', 'desc', 'hint', 'badge' => null])
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'flex w-full items-center gap-[14px] rounded-[24px] border border-white/28 bg-white/10 p-4 text-left']) }}>
    <span class="flex size-[52px] shrink-0 items-center justify-center rounded-[16px] border border-white/28 bg-white/12"><x-icon :name="$icon" /></span>
    <span class="flex min-w-0 flex-1 flex-col gap-1">
        <span class="flex items-center gap-2">
            <span class="text-[16px] font-semibold">{{ $title }}</span>
            @if ($badge)
                <span class="rounded-full border border-[#6ED4F0]/55 bg-[#6ED4F0]/16 px-2 py-[3px] text-[10px] font-semibold text-[#6ED4F0]">{{ $badge }}</span>
            @endif
        </span>
        <span class="text-[12px] text-white/68">{{ $desc }}</span>
        <span class="text-[11px] font-medium text-white/50">{{ $hint }}</span>
    </span>
    <x-icon name="chev" />
</button>