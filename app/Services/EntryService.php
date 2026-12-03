<?php
namespace App\Services;

use App\Enums\UserStatus;
use App\Exceptions\EntryException;
use App\Models\Gate;
use App\Models\ParkingSession;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Zone;
use App\Models\ZoneRow;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class EntryService
{
    private const OPEN_STATUSES = ['active', 'awaiting_payment', 'paid'];

    public function __construct(private OperatingHoursService $hours) {}

    public function enter(User $user, Gate $gate, string $method, ?Vehicle $vehicle = null): ParkingSession
    {
        try {
            return DB::transaction(fn () => $this->process($user, $gate, $method, $vehicle));
        } catch (EntryException $e) {
            // Setiap penolakan dicatat beserta alasannya
            DB::table('gate_events')->insert([
                'gate_id' => $gate->id,
                'user_id' => $user->id,
                'event' => 'entry',
                'result' => 'rejected',
                'meta' => json_encode(['code' => $e->errorCode]),
                'created_at' => now(),
            ]);
            throw $e;
        } catch (QueryException $e) {
            // Indeks unik active_user_key / active_vehicle_key = sesi ganda (BR-05)
            if (str_contains($e->getMessage(), 'active_')) {
                throw new EntryException('ACTIVE_SESSION_EXISTS', 'Anda masih memiliki parkir aktif.', 409);
            }
            throw $e;
        }
    }

    private function process(User $user, Gate $gate, string $method, ?Vehicle $vehicle): ParkingSession
    {
        if ($user->status !== UserStatus::Active) {
            throw new EntryException('ACCOUNT_NOT_ACTIVE', 'Akun Anda belum aktif.', 403);
        }

        if (! $gate->is_active || $gate->type !== 'entry') {
            throw new EntryException('QR_INVALID', 'QR tidak valid. Coba lagi atau masukkan kode manual.', 422);
        }

        if (! $this->hours->gateOpen()) {
            throw new EntryException('GATE_CLOSED', 'Gerbang tutup. Lihat jam operasional di halaman Tarif & Informasi.', 409);
        }

        $active = ParkingSession::where('user_id', $user->id)->whereIn('status', self::OPEN_STATUSES)->latest('entered_at')->first();
        if ($active) {
            throw new EntryException('ACTIVE_SESSION_EXISTS', 'Anda masih memiliki parkir aktif.', 409, ['redirect' => route('tickets.show', $active)]);
        }

        $vehicle = $this->pickVehicle($user, $vehicle);

        if (ParkingSession::where('vehicle_id', $vehicle->id)->whereIn('status', self::OPEN_STATUSES)->exists()) {
            throw new EntryException('ACTIVE_SESSION_EXISTS', 'Kendaraan ini masih memiliki parkir aktif.', 409);
        }

        // Zona ditentukan sistem dari peran (BR-04)
        $zone = Zone::where('is_active', true)->get()
            ->first(fn ($z) => in_array($user->role->value, $z->allowed_roles ?? [], true));
        if (! $zone) {
            throw new EntryException('ZONE_NOT_ALLOWED', 'Peran Anda tidak memiliki zona parkir.', 403);
        }

        // Kunci baris zona, lalu pilih baris pertama yang masih punya slot
        $rows = ZoneRow::where('zone_id', $zone->id)->where('is_active', true)
            ->orderBy('sort_order')->lockForUpdate()->get();
        $row = $rows->first(fn ($r) => $r->occupied < $r->capacity);
        if (! $row) {
            throw new EntryException('ZONE_FULL', 'Blok penuh. Masuk terkunci sementara.', 409);
        }

        $tariff = Tariff::current()->first();
        if (! $tariff) {
            throw new EntryException('TARIFF_MISSING', 'Tarif belum ditetapkan. Hubungi petugas.', 409);
        }

        $slotsBefore = (int) $rows->sum('capacity') - (int) $rows->sum('occupied');
        $insideBefore = (int) ZoneRow::where('is_active', true)->sum('occupied');

        // Nomor tiket TKT-YYYYMMDD-NNNN (BR-23)
        $today = today();
        $seq = (int) ParkingSession::where('entry_date', $today->toDateString())->lockForUpdate()->max('daily_seq') + 1;

        $session = ParkingSession::create([
            'ticket_no' => sprintf('TKT-%s-%04d', $today->format('Ymd'), $seq),
            'entry_date' => $today,
            'daily_seq' => $seq,
            'user_id' => $user->id,
            'vehicle_id' => $vehicle->id,
            'plate_snapshot' => $vehicle->plate_number,
            'zone_id' => $zone->id,
            'row_id' => $row->id,
            'entry_gate_id' => $gate->id,
            'tariff_id' => $tariff->id,
            'status' => 'active',
            'entry_method' => $method,
            'entered_at' => now(),
            'active_user_key' => $user->id,
            'active_vehicle_key' => $vehicle->id,
        ]);

        $row->increment('occupied');

        DB::table('gate_events')->insert([
            'session_id' => $session->id,
            'gate_id' => $gate->id,
            'user_id' => $user->id,
            'event' => 'entry',
            'result' => 'success',
            'meta' => json_encode([
                'method' => $method,
                'row' => $row->code,
                'slots_before' => $slotsBefore,
                'slots_after' => $slotsBefore - 1,
                'inside_before' => $insideBefore,
                'inside_after' => $insideBefore + 1,
            ]),
            'created_at' => now(),
        ]);

        // ENTRY-13: notifikasi "Berhasil masuk parkir"
        DB::table('notifications')->insert([
            'user_id' => $user->id,
            'category' => 'parkir',
            'type' => 'entry_success',
            'title' => 'Berhasil masuk parkir',
            'body' => 'Gerbang masuk · ' . $zone->name . ' · ' . $vehicle->plate_number . '.',
            'data' => json_encode(['ticket' => $session->ulid]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $session;
    }

    private function pickVehicle(User $user, ?Vehicle $vehicle): Vehicle
    {
        $vehicles = $user->vehicles()->orderByDesc('is_primary')->orderBy('id')->get();

        if ($vehicles->isEmpty()) {
            throw new EntryException('VEHICLE_NONE', 'Tambahkan kendaraan terlebih dahulu.', 422, ['redirect' => route('vehicles.create')]);
        }

        if ($vehicle && $vehicles->contains('id', $vehicle->id)) {
            return $vehicle;
        }

        if ($vehicles->count() === 1) {
            return $vehicles->first();
        }

        // ENTRY-07: lebih dari satu kendaraan, minta pengguna memilih
        throw new EntryException('VEHICLE_REQUIRED', 'Pilih kendaraan.', 422, [
            'vehicles' => $vehicles->map(fn ($v) => [
                'id' => $v->ulid,
                'plate' => $v->plate_number,
                'primary' => $v->is_primary,
                'status' => $v->verification_status->value,
            ])->all(),
        ]);
    }
}