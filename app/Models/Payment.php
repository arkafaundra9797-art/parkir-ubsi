<?php
namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasPublicUlid;

    protected $guarded = [];
    protected $casts = [
        'method' => PaymentMethod::class,
        'status' => PaymentStatus::class,
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'raw_payload' => 'array',
    ];

    public function invoice() { return $this->belongsTo(Invoice::class); }
}