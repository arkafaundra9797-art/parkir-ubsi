@props(['label', 'icon', 'type' => 'text', 'error' => null, 'labelBind' => null])
<div x-data="{ show: false }" class="flex w-full flex-col gap-2">
    <label for="{{ $attributes->get('name') }}" class="text-[14px] font-medium text-white/95" @if ($labelBind) x-text="{{ $labelBind }}" @endif>{{ $label }}</label>
    <div class="flex h-[52px] items-center gap-3 rounded-[16px] border bg-white/12 px-4 {{ $error ? 'border-[#FF9FB0]' : 'border-white/22' }}">
        <x-icon :name="$icon" />
        <input id="{{ $attributes->get('name') }}" type="{{ $type }}" @if ($type === 'password') :type="show ? 'text' : 'password'" @endif
            {{ $attributes->merge(['class' => 'min-w-0 flex-1 bg-transparent text-[15px] text-white outline-none placeholder:text-white/60']) }}>
        @if ($type === 'password')
            <button type="button" @click="show = !show" class="text-white" aria-label="Tampilkan atau sembunyikan kata sandi">
                <x-icon name="eye" />
            </button>
        @endif
    </div>
    @if ($error)
        <p class="text-[12px] text-[#FF9FB0]">{{ $error }}</p>
    @endif
</div>