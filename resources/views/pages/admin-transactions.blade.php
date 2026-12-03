@use('App\Support\Fmt')
@php
    $input = 'h-[48px] rounded-[12px] border border-white/22 bg-white/12 px-3 text-[14px] text-white outline-none [color-scheme:dark]';
    $chip = [
        'pending' => ['Menunggu', '#FFC74D'], 'success' => ['Berhasil', '#3ddb99'], 'failed' => ['Gagal', '#FF6B7A'],
        'expired' => ['Kedaluwarsa', '#9aa3d6'], 'cancelled' => ['Dibatalkan', '#9aa3d6'],
    ];
@endphp
<x-layouts.admin title="Transaksi" active="transactions">

    @if ($errors->any())
        <p class="rounded-[16px] border border-[#FF6B7A]/50 bg-[#FF6B7A]/12 px-4 py-3 text-[14px] text-[#FF9FB0]">{{ $errors->first() }}</p>
    @endif

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.transactions') }}" class="flex flex-wrap items-center gap-2 rounded-[28px] border border-white/30 bg-white/8 p-4">
        <input type="date" name="from" value="{{ $filters['from'] }}" class="{{ $input }}">
        <span class="text-white/50">sampai</span>
        <input type="date" name="to" value="{{ $filters['to'] }}" class="{{ $input }}">
        <select name="method" class="{{ $input }}">
            <option value="">Semua metode</option>
            <option value="qris" @selected($filters['method'] === 'qris')>QRIS</option>
            <option value="cash" @selected($filters['method'] === 'cash')>Tunai</option>
        </select>
        <select name="status" class="{{ $input }}">
            <option value="">Semua status</option>
            @foreach ($chip as $value => [$label])
                <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <input name="q" value="{{ $filters['q'] }}" placeholder="TRX, INV, atau plat" autocomplete="off" class="{{ $input }} min-w-[160px] flex-1 [color-scheme:normal]">
        <label class="flex items-center gap-2 text-[13px] font-medium">
            <input type="checkbox" name="review" value="1" @checked($filters['review']) class="size-5 accent-[#4a5cff]">Perlu tinjauan
            <span class="rounded-full bg-[#FFC74D]/25 px-2 py-[2px] text-[12px] font-semibold text-[#FFC74D]">{{ $reviewCount }}</span>
        </label>
        <button class="h-[48px] rounded-[12px] bg-white px-5 text-[14px] font-semibold text-navy">Terapkan</button>
    </form>

    <div class="rounded-[22px] border border-[#3ddb99]/40 bg-[#3ddb99]/10 px-5 py-3 text-[14px]">
        Total berhasil pada filter ini: <span class="text-[20px] font-bold">{{ Fmt::rupiah($successTotal) }}</span>
    </div>

    {{-- Daftar --}}
    <div class="flex flex-col gap-2">
        @forelse ($payments as $p)
            @php
                [$sText, $sColor] = $chip[$p->status->value];
                $raw = (array) $p->raw_payload;
                $needsReview = isset($raw['review']) && ! isset($raw['review_resolved']);
            @endphp
            <div class="flex flex-col gap-3 rounded-[22px] border {{ $needsReview ? 'border-[#FFC74D]/60' : 'border-white/30' }} bg-white/8 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-[15px] font-semibold">{{ $p->trx_no }} · {{ Fmt::rupiah($p->amount) }}</p>
                        <p class="text-[12px] text-white/55">
                            {{ $p->created_at->translatedFormat('j M, H.i') }} · {{ $p->method->value === 'qris' ? 'QRIS' : 'Tunai' }}
                            · {{ $p->invoice->invoice_no }} · {{ $p->invoice->session->plate_snapshot }}
                            @if ($p->confirmed_by) · dikonfirmasi {{ $staff[$p->confirmed_by] ?? 'petugas' }} @endif
                            @if ($p->gateway_ref) · {{ $p->gateway_ref }} @endif
                        </p>
                    </div>
                    <span class="rounded-full border px-3 py-1 text-[12px] font-semibold" style="color: {{ $sColor }}; background: {{ $sColor }}29; border-color: {{ $sColor }}8c">{{ $sText }}</span>
                </div>

                @if ($p->status->value === 'pending' && $p->method->value === 'qris')
                    <form method="POST" action="{{ route('admin.transactions.check', $p) }}">@csrf
                        <button class="h-[44px] rounded-[12px] border border-white/25 bg-white/10 px-4 text-[13px] font-semibold">Cek ke Gateway</button>
                    </form>
                @endif

                @if ($needsReview)
                    <div class="flex flex-col gap-2 rounded-[16px] border border-[#FFC74D]/40 bg-[#FFC74D]/10 p-3">
                        <p class="text-[13px] font-semibold text-[#FFC74D]">Perlu tinjauan: {{ $raw['review'] }}</p>
                        <form method="POST" action="{{ route('admin.transactions.resolve', $p) }}" class="flex flex-col gap-2 sm:flex-row">
                            @csrf
                            <input name="note" placeholder="Catatan tinjauan (mis. dana dikembalikan lewat petugas)" autocomplete="off" class="{{ $input }} min-w-0 flex-1 [color-scheme:normal]">
                            <button class="h-[48px] rounded-[12px] bg-[#FFC74D] px-5 text-[14px] font-bold text-[#2b1f00]">Tandai Selesai</button>
                        </form>
                    </div>
                @elseif (isset($raw['review_resolved']))
                    <p class="text-[12px] text-white/50">Ditinjau {{ $raw['review_resolved']['by'] }}: {{ $raw['review_resolved']['note'] }}</p>
                @endif
            </div>
        @empty
            <p class="rounded-[24px] border border-white/20 bg-white/6 py-8 text-center text-[14px] text-white/55">Tidak ada transaksi pada filter ini.</p>
        @endforelse
    </div>

    <div class="flex items-center justify-between">
        @if ($payments->previousPageUrl())
            <a href="{{ $payments->previousPageUrl() }}" class="h-[44px] rounded-[14px] border border-white/25 bg-white/10 px-5 text-[14px] font-medium leading-[44px]">← Sebelumnya</a>
        @else <span></span> @endif
        @if ($payments->nextPageUrl())
            <a href="{{ $payments->nextPageUrl() }}" class="h-[44px] rounded-[14px] border border-white/25 bg-white/10 px-5 text-[14px] font-medium leading-[44px]">Berikutnya →</a>
        @endif
    </div>

</x-layouts.admin>