<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VehicleChangeRequest extends Model
{
    protected $guarded = [];
    protected $casts = ['reviewed_at' => 'datetime'];

    public function vehicle() { return $this->belongsTo(Vehicle::class); }
}