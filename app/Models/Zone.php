<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Zone extends Model
{
    protected $guarded = [];
    protected $casts = ['allowed_roles' => 'array', 'is_active' => 'boolean'];

    public function rows() { return $this->hasMany(ZoneRow::class); }
}