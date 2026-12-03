@php $input = 'h-[52px] rounded-[14px] border border-white/22 bg-white/12 px-4 text-[14px] text-white outline-none placeholder:text-white/40'; @endphp
<x-layouts.admin title="Audit Log" active="audit">

    <form method="GET" action="{{ route('admin.audit') }}" class="flex flex-wrap gap-2 rounded-[28px] border border-white/30 bg-white/8 p-4">
        <select name="action" class="{{ $input }} [color-scheme:dark]">
            <option value="">Semua aksi</option>
            @foreach ($actions as $a)
                <option value="{{ $a }}" @selected($action === $a)>{{ $a }}</option>
            @endforeach
        </select>
        <input name="q" value="{{ $q }}" placeholder="Nama pelaku" autocomplete="off" class="{{ $input }} min-w-[160px] flex-1">
        <input type="date" name="date" value="{{ $date }}" class="{{ $input }} [color-scheme:dark]">
        <button class="h-[52px] rounded-[14px] bg-white px-6 text-[15px] font-semibold text-navy">Filter</button>
    </form>

    @error('date')
        <p class="rounded-[16px] border border-[#FF6B7A]/50 bg-[#FF6B7A]/12 px-4 py-3 text-[14px] text-[#FF9FB0]">Format tanggal tidak valid.</p>
    @enderror

    <div class="flex flex-col gap-2 rounded-[28px] border border-white/30 bg-white/8 p-4">
        @forelse ($logs as $log)
            @unless ($loop->first)
                <div class="h-px bg-white/10"></div>
            @endunless
            <details class="group py-1">
                <summary class="flex cursor-pointer list-none flex-wrap items-center gap-x-3 gap-y-1">
                    <span class="w-[110px] shrink-0 text-[12px] text-white/50">{{ \Illuminate\Support\Carbon::parse($log->created_at)->translatedFormat('j M, H.i.s') }}</span>
                    <span class="rounded-full border border-white/25 bg-white/10 px-3 py-[3px] text-[12px] font-semibold">{{ $log->action }}</span>
                    <span class="text-[13px] text-white/80">{{ $log->entity }}{{ $log->entity_id ? ' #' . $log->entity_id : '' }}</span>
                    <span class="ml-auto text-[13px] font-medium">{{ $log->actor_name ?? 'sistem' }}</span>
                </summary>
                <div class="mt-2 grid gap-2 rounded-[16px] bg-[#050A29]/45 p-3 text-[12px] md:grid-cols-2">
                    <div>
                        <p class="mb-1 font-semibold text-white/60">Sebelum</p>
                        <pre class="whitespace-pre-wrap break-all text-white/80">{{ $log->before ?? '-' }}</pre>
                    </div>
                    <div>
                        <p class="mb-1 font-semibold text-white/60">Sesudah</p>
                        <pre class="whitespace-pre-wrap break-all text-white/80">{{ $log->after ?? '-' }}</pre>
                    </div>
                    <p class="text-white/45 md:col-span-2">IP {{ $log->ip ?? '-' }}</p>
                </div>
            </details>
        @empty
            <p class="py-8 text-center text-[13px] text-white/55">Belum ada catatan audit.</p>
        @endforelse
    </div>

    <div class="flex items-center justify-between">
        @if ($logs->previousPageUrl())
            <a href="{{ $logs->previousPageUrl() }}" class="h-[44px] rounded-[14px] border border-white/25 bg-white/10 px-5 text-[14px] font-medium leading-[44px]">← Sebelumnya</a>
        @else <span></span> @endif
        @if ($logs->nextPageUrl())
            <a href="{{ $logs->nextPageUrl() }}" class="h-[44px] rounded-[14px] border border-white/25 bg-white/10 px-5 text-[14px] font-medium leading-[44px]">Berikutnya →</a>
        @endif
    </div>

</x-layouts.admin>