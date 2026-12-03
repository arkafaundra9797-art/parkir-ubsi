@props(['icon', 'label', 'value' => null, 'chev' => true])
@php $tag = $attributes->has('href') ? 'a' : 'div'; @endphp
<{{ $tag }} {{ $attributes->merge(['class' => 'flex w-full items-center gap-3 py-2 text-left']) }}>
    <span class="flex size-[36px] shrink-0 items-center justify-center rounded-[12px] border border-white/22 bg-white/10"><x-icon :name="$icon" /></span>
    <span class="min-w-0 flex-1 text-[14px] font-medium">{{ $label }}</span>
    @if ($value)
        <span class="shrink-0 text-[13px] text-white/60">{{ $value }}</span>
    @endif
    @if ($chev)
        <x-icon name="chev" />
    @endif
</{{ $tag }}>