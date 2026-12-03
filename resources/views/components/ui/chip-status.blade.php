@props(['status'])
@php $c = $status->color(); @endphp
<span class="inline-flex shrink-0 items-center gap-[6px] rounded-full border px-[10px] py-[5px] text-[12px] font-semibold"
    style="color: {{ $c }}; background: {{ $c }}29; border-color: {{ $c }}8c">
    <span class="size-[6px] rounded-full" style="background: {{ $c }}"></span>
    {{ $status->label() }}
</span>