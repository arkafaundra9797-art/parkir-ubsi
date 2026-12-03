<?php
namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasPublicUlid;

    protected $guarded = [];
    protected $casts = [
        'status' => InvoiceStatus::class,
        'issued_at' => 'datetime',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function session() { return $this->belongsTo(ParkingSession::class, 'session_id'); }
    public function payments() { return $this->hasMany(Payment::class); }
}