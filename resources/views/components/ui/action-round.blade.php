@props(['icon', 'label', 'href' => '#', 'primary' => false])
<a href="{{ $href }}" class="flex w-[104px] flex-col items-center gap-2">
    <span class="flex h-[60px] w-[104px] items-center justify-center rounded-[22px] border {{ $primary ? 'border-white/50 bg-[#4a5cff]/95' : 'border-white/25 bg-white/10' }}">
        <x-icon :name="$icon" />
    </span>
    <span class="text-[12px] font-medium text-white/80">{{ $label }}</span>
</a>