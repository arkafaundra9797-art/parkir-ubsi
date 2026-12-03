<?php
namespace App\Models;

use App\Enums\SessionStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

class ParkingSession extends Model
{
    use HasPublicUlid;

    protected $guarded = [];
    protected $casts = [
        'status' => SessionStatus::class,
        'entry_date' => 'date',
        'entered_at' => 'datetime',
        'paid_at' => 'datetime',
        'exit_deadline_at' => 'datetime',
        'exited_at' => 'datetime',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function vehicle() { return $this->belongsTo(Vehicle::class); }
    public function zone() { return $this->belongsTo(Zone::class); }
    public function row() { return $this->belongsTo(ZoneRow::class, 'row_id'); }
    public function tariff() { return $this->belongsTo(Tariff::class); }
    public function entryGate() { return $this->belongsTo(Gate::class, 'entry_gate_id'); }
    public function invoices() { return $this->hasMany(Invoice::class, 'session_id'); }
}