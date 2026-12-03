<?php
namespace App\Models;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use SoftDeletes, HasPublicUlid;

    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'role' => Role::class,
        'status' => UserStatus::class,
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password' => 'hashed',
        'two_factor_enabled' => 'boolean',
    ];

    public function vehicles() { return $this->hasMany(Vehicle::class); }
    public function parkingSessions() { return $this->hasMany(ParkingSession::class); }
}