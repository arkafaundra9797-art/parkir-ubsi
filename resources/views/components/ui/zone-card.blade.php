@props(['card'])
<div class="flex min-w-0 flex-1 flex-col gap-[10px] rounded-[24px] border border-white/28 bg-white/10 p-4">
    <p class="text-[13px] font-medium text-white/80">{{ $card['name'] }}</p>
    <div class="flex items-baseline gap-[6px]">
        <span class="text-[32px] font-semibold leading-none">{{ $card['free'] }}</span>
        <span class="text-[13px] font-medium text-white/60">/ {{ $card['capacity'] }} slot</span>
    </div>
    <div class="h-[6px] overflow-hidden rounded-[3px] bg-white/15">
        <div class="h-full rounded-[3px]" style="width: {{ $card['pct'] }}%; background: {{ $card['status']->color() }}"></div>
    </div>
    <div><x-ui.chip-status :status="$card['status']" /></div>
</div>