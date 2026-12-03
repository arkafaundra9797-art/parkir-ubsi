@props(['label'])
<label class="flex items-center gap-2 text-[13px] text-white/90">
    <input type="checkbox" {{ $attributes->merge(['class' => 'size-5 appearance-none rounded-[6px] border-[1.5px] border-white/70 bg-white/8 checked:border-white checked:bg-white']) }}>
    {{ $label }}
</label>