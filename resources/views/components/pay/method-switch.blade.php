@props(['active' => 'qris', 'invoice'])
<div class="flex w-full gap-1 rounded-[18px] border border-white/22 bg-white/8 p-1">
    @foreach (['qris' => ['QRIS', 'qr'], 'cash' => ['Tunai', 'cash']] as $key => [$label, $icon])
        @if ($active === $key)
            <span class="flex flex-1 items-center justify-center gap-2 rounded-[14px] bg-white px-2 py-[11px] text-[13px] font-semibold text-navy">
                <x-icon :name="$icon" style="width:16px;height:16px" />{{ $label }}
            </span>
        @else
            <form method="POST" action="{{ route('pay.start', $invoice) }}" class="flex flex-1">
                @csrf
                <button name="method" value="{{ $key }}" class="flex w-full items-center justify-center gap-2 rounded-[14px] px-2 py-[11px] text-[13px] font-medium text-white/75">
                    <x-icon :name="$icon" style="width:16px;height:16px" />{{ $label }}
                </button>
            </form>
        @endif
    @endforeach
</div> 