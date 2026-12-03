@props(['variant' => 'primary'])
@php
    $styles = [
        'primary' => 'h-[54px] bg-white text-navy font-semibold shadow-[0_8px_12px_rgba(51,77,255,0.45)]',
        'accent'  => 'h-[54px] bg-accent text-white font-semibold',
        'social'  => 'h-[52px] border border-white/28 bg-white/10 text-[15px] font-medium text-white',
    ][$variant];
    $classes = "flex w-full items-center justify-center gap-2 rounded-[16px] text-base transition active:scale-[0.98] $styles";
@endphp
@if ($attributes->has('href'))
    <a {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
        @if ($variant !== 'social') <x-icon name="arrow" /> @endif
    </a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>
        {{ $slot }}
        @if ($variant !== 'social') <x-icon name="arrow" /> @endif
    </button>
@endif