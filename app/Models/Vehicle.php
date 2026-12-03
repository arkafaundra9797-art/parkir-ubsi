<?php
namespace App\Models;

use App\Enums\VerificationStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use SoftDeletes, HasPublicUlid;

    protected $guarded = [];
    protected $casts = [
        'verification_status' => VerificationStatus::class,
        'is_primary' => 'boolean',
        'verified_at' => 'datetime',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function changeRequests() { return $this->hasMany(VehicleChangeRequest::class); }
}