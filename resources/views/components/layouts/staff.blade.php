@php
    $tabs = [
        ['key' => 'home', 'label' => 'Ringkasan', 'route' => 'staff.home'],
        ['key' => 'exit', 'label' => 'Scan Keluar', 'route' => 'staff.exit'],
        ['key' => 'cash', 'label' => 'Konfirmasi Tunai', 'route' => 'staff.cash'],
        ['key' => 'vehicles', 'label' => 'Verifikasi', 'route' => 'staff.vehicles'],
        ['key' => 'plate', 'label' => 'Cari Plat', 'route' => 'staff.plate'],
        ['key' => 'shift', 'label' => 'Laporan Shift', 'route' => 'staff.shift'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ?? 'Panel Petugas' }} · Parkir UBSI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-app min-h-screen overflow-x-hidden font-sans text-white antialiased">
    <div class="mx-auto flex min-h-screen w-full max-w-[960px] flex-col gap-5 px-4 pb-10 pt-5 md:px-8">

        <header class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-ubsi.png') }}" alt="" class="size-[44px] rounded-[14px] object-cover">
                <div class="flex flex-col">
                    <p class="text-[17px] font-semibold">Panel Petugas</p>
                    <p class="text-[12px] text-white/60">{{ auth()->user()->name }} · {{ ucfirst(auth()->user()->role->value) }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="flex h-[48px] items-center gap-2 rounded-[16px] border border-white/25 bg-white/10 px-4 text-[14px] font-medium">
                    <x-icon name="logout" />Keluar
                </button>
            </form>
        </header>

        <nav class="flex gap-2 overflow-x-auto pb-1">
            @foreach ($tabs as $tab)
                @php $enabled = Route::has($tab['route']); @endphp
                @if ($enabled)
                    <a href="{{ route($tab['route']) }}"
                        class="flex h-[48px] shrink-0 items-center rounded-full px-5 text-[14px] {{ ($active ?? null) === $tab['key'] ? 'bg-white font-semibold text-navy' : 'border border-white/22 bg-white/8 font-medium text-white/85' }}">{{ $tab['label'] }}</a>
                @else
                    <span title="Segera" class="flex h-[48px] shrink-0 items-center rounded-full border border-white/12 bg-white/4 px-5 text-[14px] font-medium text-white/35">{{ $tab['label'] }}</span>
                @endif
            @endforeach
        </nav>

        @if (session('status'))
            <p class="rounded-[16px] border border-ok/40 bg-ok/10 px-4 py-3 text-[14px] text-ok">{{ session('status') }}</p>
        @endif

        {{ $slot }}
    </div>
</body>
</html>