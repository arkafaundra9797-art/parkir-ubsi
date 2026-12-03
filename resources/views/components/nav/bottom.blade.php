@props(['active' => null])
@php
    $tabs = [
        ['key' => 'home', 'icon' => 'home', 'href' => route('beranda'), 'label' => 'Beranda'],
        ['key' => 'map', 'icon' => 'map', 'href' => route('map'), 'label' => 'Peta'],
        ['key' => 'scan', 'icon' => 'qr', 'href' => route('entry.scan'), 'label' => 'Scan'],
        ['key' => 'bill', 'icon' => 'receipt', 'href' => route('billing'), 'label' => 'Tagihan'],
        ['key' => 'profile', 'icon' => 'user', 'href' => route('profile'), 'label' => 'Profil'],
    ];
@endphp
<nav class="fixed inset-x-0 bottom-0 z-20 mx-auto w-full max-w-[430px] px-5 pb-4" aria-label="Navigasi utama">
    <div class="flex h-[68px] items-center justify-between rounded-[34px] border border-white/30 bg-white/10 px-[10px] py-2 backdrop-blur-xl">
        @foreach ($tabs as $tab)
            <a href="{{ $tab['href'] }}" aria-label="{{ $tab['label'] }}"
                class="flex size-[52px] items-center justify-center rounded-[26px] {{ $tab['key'] === 'scan' ? 'bg-[#4a5cff]' : ($active === $tab['key'] ? 'bg-white/20' : '') }}">
                <x-icon :name="$tab['icon']" />
            </a>
        @endforeach
    </div>
</nav>