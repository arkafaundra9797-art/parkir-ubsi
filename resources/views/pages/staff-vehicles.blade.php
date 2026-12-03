<x-layouts.staff title="Verifikasi Kendaraan" active="vehicles">

    @if ($errors->any())
        <p class="rounded-[16px] border border-[#FF6B7A]/50 bg-[#FF6B7A]/12 px-4 py-3 text-[14px] text-[#FF9FB0]">{{ $errors->first() }}</p>
    @endif

    <div class="flex items-center justify-between">
        <p class="text-[20px] font-semibold">Kendaraan Baru</p>
        <span class="rounded-full bg-white/15 px-3 py-1 text-[13px] font-semibold">{{ $vehicles->count() }}</span>
    </div>

    @forelse ($vehicles as $v)
        <x-staff.review-card
            :plate="$v->plate_number"
            :owner="$v->user->name . ' · ' . ucfirst($v->user->role->value) . ' ' . $v->user->identity_number"
            :meta="'Didaftarkan ' . $v->created_at->translatedFormat('j M, H.i') . ' WIB'"
            :photo="$v->stnk_photo_path ? route('staff.stnk.vehicle', $v) : null"
            :action="route('staff.vehicles.review', $v)" />
    @empty
        <p class="rounded-[24px] border border-white/20 bg-white/6 py-8 text-center text-[14px] text-white/55">Tidak ada kendaraan yang menunggu verifikasi.</p>
    @endforelse

    <div class="mt-2 flex items-center justify-between">
        <p class="text-[20px] font-semibold">Permintaan Ubah Plat</p>
        <span class="rounded-full bg-white/15 px-3 py-1 text-[13px] font-semibold">{{ $requests->count() }}</span>
    </div>

    @forelse ($requests as $r)
        <x-staff.review-card
            :plate="$r->requested_plate"
            :old-plate="$r->vehicle->plate_number"
            :owner="$r->vehicle->user->name . ' · ' . ucfirst($r->vehicle->user->role->value) . ' ' . $r->vehicle->user->identity_number"
            :meta="'Diajukan ' . $r->created_at->translatedFormat('j M, H.i') . ' WIB'"
            :photo="$r->stnk_photo_path ? route('staff.stnk.request', $r) : null"
            :action="route('staff.vehicle-requests.review', $r)" />
    @empty
        <p class="rounded-[24px] border border-white/20 bg-white/6 py-8 text-center text-[14px] text-white/55">Tidak ada permintaan ubah plat.</p>
    @endforelse

</x-layouts.staff>