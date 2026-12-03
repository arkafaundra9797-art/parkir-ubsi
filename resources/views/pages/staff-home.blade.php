<x-layouts.staff title="Ringkasan" active="home">
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
        @foreach ([
            ['Masuk hari ini', $masuk, 'in', null],
            ['Keluar hari ini', $keluar, 'out', null],
            ['Motor di dalam', $inside . ' / ' . $capacity, 'parking', null],
            ['Antrean tunai', $cashPending, 'cash', 'staff.cash'],
            ['Menunggu verifikasi', $verifyPending, 'bike', 'staff.vehicles'],
        ] as [$label, $value, $icon, $route])
            @php $link = $route && Route::has($route) ? route($route) : null; @endphp
            <{{ $link ? 'a' : 'div' }} @if ($link) href="{{ $link }}" @endif
                class="flex min-h-[110px] flex-col justify-between rounded-[24px] border border-white/30 bg-white/8 p-4">
                <x-icon :name="$icon" />
                <div>
                    <p class="text-[32px] font-semibold leading-none">{{ $value }}</p>
                    <p class="mt-1 text-[13px] text-white/65">{{ $label }}</p>
                </div>
            </{{ $link ? 'a' : 'div' }}>
        @endforeach
    </div>

    <div class="grid gap-3 md:grid-cols-2">
        <a href="{{ route('staff.exit') }}" class="flex h-[64px] items-center justify-center gap-3 rounded-[20px] bg-white text-[16px] font-semibold text-navy"><x-icon name="qr" />Scan Keluar</a>
        <a href="{{ route('staff.cash') }}" class="flex h-[64px] items-center justify-center gap-3 rounded-[20px] border border-white/30 bg-white/10 text-[16px] font-semibold"><x-icon name="cash" />Konfirmasi Tunai</a>
    </div>
</x-layouts.staff>