@props(['icon', 'title', 'desc', 'key', 'on' => true])
<div class="flex items-center gap-3 py-2"
    x-data="prefToggle(@js(['key' => $key, 'on' => $on, 'url' => route('profile.preferences'), 'csrf' => csrf_token()]))">
    <span class="flex size-[36px] shrink-0 items-center justify-center rounded-[12px] border border-white/22 bg-white/10"><x-icon :name="$icon" /></span>
    <span class="flex min-w-0 flex-1 flex-col gap-0.5">
        <span class="text-[14px] font-medium">{{ $title }}</span>
        <span class="text-[12px] text-white/60">{{ $desc }}</span>
    </span>
    <button type="button" role="switch" :aria-checked="on" @click="flip()" aria-label="{{ $title }}"
        class="relative h-[28px] w-[46px] shrink-0 rounded-full border transition"
        :class="on ? 'border-[#8c9eff]/70 bg-[#4a5cff]' : 'border-white/30 bg-white/15'">
        <span class="absolute top-[3px] size-[20px] rounded-full bg-white shadow transition-all" :class="on ? 'left-[22px]' : 'left-[3px]'"></span>
    </button>
</div>