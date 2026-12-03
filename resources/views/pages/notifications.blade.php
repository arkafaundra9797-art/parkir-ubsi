<x-layouts.main title="Notifikasi" active="home">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <a href="{{ route('beranda') }}" aria-label="Kembali" class="flex size-[46px] items-center justify-center rounded-[16px] border border-white/25 bg-white/10"><x-icon name="back" /></a>
        <p class="text-[17px] font-semibold">Notifikasi</p>
        <span class="size-[46px]"></span>
    </div>

    {{-- Filter --}}
    <div class="flex gap-2 overflow-x-auto">
        @foreach ([null => 'Semua'] + $categories as $key => $label)
            <a href="{{ route('notifications.index', array_filter(['kategori' => $key])) }}"
                class="shrink-0 rounded-full px-[14px] py-[9px] text-[13px] {{ $kategori === $key ? 'bg-white font-semibold text-navy' : 'border border-white/22 bg-white/8 font-medium text-white/80' }}">{{ $label }}</a>
        @endforeach
    </div>

    {{-- Ringkasan --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <span class="size-2 rounded-full bg-[#4A5CFF]"></span>
            <p class="text-[13px] font-medium text-white/75">{{ $unread }} belum dibaca</p>
        </div>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="flex items-center gap-[6px] text-[13px] font-semibold {{ $unread === 0 ? 'opacity-50' : '' }}">
                <x-icon name="check" style="width:16px;height:16px" />Tandai semua dibaca
            </button>
        </form>
    </div>

    {{-- Feed --}}
    @forelse ($groups as $label => $items)
        <div class="flex flex-col gap-[10px]">
            <div class="flex items-center justify-between">
                <p class="text-[16px] font-semibold">{{ $label }}</p>
                <p class="text-[12px] font-medium text-white/60">{{ $items->first()->created_at->translatedFormat('l, j M') }}</p>
            </div>
            <div class="flex flex-col gap-[2px] rounded-[28px] border border-white/30 bg-white/8 p-2">
                @foreach ($items as $n)
                    <x-notif.item :n="$n" />
                @endforeach
            </div>
        </div>
    @empty
        <div class="flex flex-col items-center gap-3 rounded-[28px] border border-white/30 bg-white/8 p-[18px] text-center">
            <span class="flex size-[44px] items-center justify-center rounded-[14px] border border-white/28 bg-white/12"><x-icon name="bell" /></span>
            <p class="text-[16px] font-semibold">Belum ada notifikasi</p>
            <p class="text-[12px] text-white/65">Info parkir dan pembayaran Anda akan muncul di sini.</p>
        </div>
    @endforelse

    <x-ui.button variant="social" href="{{ route('profile') }}">Atur Preferensi Notifikasi</x-ui.button>
    <p class="text-center text-[12px] text-white/50">Notifikasi disimpan selama 30 hari.</p>

</x-layouts.main>