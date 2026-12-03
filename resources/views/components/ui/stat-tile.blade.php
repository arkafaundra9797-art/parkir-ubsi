@props(['icon', 'value', 'label'])
<div class="flex min-w-0 flex-1 flex-col gap-[6px] rounded-[20px] border border-white/22 bg-white/10 p-[14px]">
    <x-icon :name="$icon" />
    <p class="text-[24px] font-semibold">{{ $value }}</p>
    <p class="text-[12px] text-white/65">{{ $label }}</p>
</div>