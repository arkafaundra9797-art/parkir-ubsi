@php $unread = \App\Models\Notification::where('user_id', auth()->id())->whereNull('read_at')->count(); @endphp
<a href="{{ route('notifications.index') }}" aria-label="Notifikasi" class="relative flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10">
    <x-icon name="bell" />
    @if ($unread > 0)
        <span class="absolute right-[11px] top-[11px] size-[9px] rounded-full border border-white/60 bg-[#FF6B7A]"></span>
    @endif
</a>