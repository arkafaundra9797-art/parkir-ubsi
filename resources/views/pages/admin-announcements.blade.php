@php $input = 'h-[52px] w-full rounded-[14px] border border-white/22 bg-white/12 px-4 text-[15px] text-white outline-none placeholder:text-white/40 [color-scheme:dark]'; @endphp
<x-layouts.admin title="Pengumuman" active="announcements">

    @if ($errors->any())
        <p class="rounded-[16px] border border-[#FF6B7A]/50 bg-[#FF6B7A]/12 px-4 py-3 text-[14px] text-[#FF9FB0]">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('admin.announcements.store') }}" class="flex flex-col gap-3 rounded-[28px] border border-white/30 bg-white/8 p-5">
        @csrf
        <p class="text-[18px] font-semibold">Buat Pengumuman</p>
        <input name="title" value="{{ old('title') }}" placeholder="Judul, mis. Perbaikan paving area samping lobi" autocomplete="off" class="{{ $input }}">
        <textarea name="body" rows="3" placeholder="Isi pengumuman" class="w-full rounded-[14px] border border-white/22 bg-white/12 p-4 text-[15px] text-white outline-none placeholder:text-white/40">{{ old('body') }}</textarea>
        <div class="grid gap-3 md:grid-cols-3">
            <label class="flex flex-col gap-1">
                <span class="text-[13px] font-medium text-white/80">Tingkat</span>
                <select name="level" class="{{ $input }}">
                    @foreach (['info' => 'Info', 'warning' => 'Peringatan', 'important' => 'Penting'] as $v => $l)
                        <option value="{{ $v }}" @selected(old('level', 'info') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1">
                <span class="text-[13px] font-medium text-white/80">Mulai tayang</span>
                <input type="datetime-local" name="starts_at" value="{{ old('starts_at', now()->format('Y-m-d\TH:i')) }}" class="{{ $input }}">
            </label>
            <label class="flex flex-col gap-1">
                <span class="text-[13px] font-medium text-white/80">Berakhir (opsional)</span>
                <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="{{ $input }}">
            </label>
        </div>
        <p class="text-[12px] text-white/55">Pengumuman tampil di Beranda dan dikirim sebagai notifikasi ke pengguna yang tidak mematikannya. Pengumuman terjadwal dikirim otomatis saat waktunya tiba.</p>
        <button class="h-[52px] self-start rounded-[14px] bg-white px-6 text-[15px] font-semibold text-navy">Simpan</button>
    </form>

    <div class="flex flex-col gap-3">
        @forelse ($announcements as $a)
            @php
                [$text, $color] = $a->starts_at->greaterThan(now()) ? ['Terjadwal', '#6ED4F0']
                    : (($a->ends_at === null || $a->ends_at->greaterThanOrEqualTo(now())) ? ['Tayang', '#3ddb99'] : ['Berakhir', '#9aa3d6']);
                $levelLabel = ['info' => 'Info', 'warning' => 'Peringatan', 'important' => 'Penting'][$a->level] ?? $a->level;
            @endphp
            <div class="flex flex-col gap-3 rounded-[24px] border border-white/30 bg-white/8 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="mt-[7px] size-[10px] shrink-0 rounded-full" style="background: {{ $a->dotColor() }}"></span>
                        <div class="min-w-0">
                            <p class="text-[16px] font-semibold">{{ $a->title }}</p>
                            <p class="text-[13px] text-white/70">{{ $a->body }}</p>
                            <p class="mt-1 text-[12px] text-white/50">{{ $levelLabel }} · {{ $a->starts_at->translatedFormat('j M, H.i') }}{{ $a->ends_at ? ' – ' . $a->ends_at->translatedFormat('j M, H.i') : ' · tanpa batas akhir' }}</p>
                        </div>
                    </div>
                    <span class="rounded-full border px-3 py-1 text-[12px] font-semibold" style="color: {{ $color }}; background: {{ $color }}29; border-color: {{ $color }}8c">{{ $text }}</span>
                </div>
                <div class="flex gap-2">
                    @if ($text === 'Tayang')
                        <form method="POST" action="{{ route('admin.announcements.end', $a) }}">@csrf
                            <button class="h-[44px] rounded-[14px] border border-white/25 bg-white/10 px-4 text-[13px] font-medium">Akhiri Sekarang</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.announcements.delete', $a) }}" onsubmit="return confirm('Hapus pengumuman ini?')">@csrf
                        <button class="h-[44px] rounded-[14px] border border-[#FF6B7A]/60 bg-[#FF6B7A]/12 px-4 text-[13px] font-semibold text-[#FF9FB0]">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="rounded-[24px] border border-white/20 bg-white/6 py-8 text-center text-[14px] text-white/55">Belum ada pengumuman.</p>
        @endforelse
    </div>

</x-layouts.admin>