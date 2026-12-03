@props(['n'])
@php
    [$icon, $color] = $n->style();
    $url = $n->actionUrl();
    $label = $n->actionLabel();
    $unread = $n->read_at === null;
@endphp
<form method="POST" action="{{ route('notifications.read', $n) }}">
    @csrf
    <button type="submit" class="flex w-full items-start gap-3 rounded-[18px] p-3 text-left {{ $unread ? 'bg-white/7' : '' }}">
        <span class="flex size-[44px] shrink-0 items-center justify-center rounded-[14px] border"
            style="background: {{ $color }}33; border-color: {{ $color }}8c"><x-icon :name="$icon" /></span>
        <span class="flex min-w-0 flex-1 flex-col gap-1">
            <span class="flex items-center gap-2">
                <span class="min-w-0 flex-1 text-[14px] font-semibold">{{ $n->title }}</span>
                @if ($unread)
                    <span class="size-2 shrink-0 rounded-full bg-[#4A5CFF]"></span>
                @endif
                <span class="shrink-0 text-[12px] text-white/50">{{ $n->created_at->format('H.i') }}</span>
            </span>
            <span class="text-[12px] text-white/72">{{ $n->body }}</span>
            @if ($url && $label)
                <span class="mt-0.5 self-start rounded-full border border-white/30 bg-white/14 px-3 py-[6px] text-[12px] font-semibold">{{ $label }}</span>
            @endif
        </span>
    </button>
</form>