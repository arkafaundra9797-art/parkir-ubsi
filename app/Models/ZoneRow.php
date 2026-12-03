<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZoneRow extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    public function zone() { return $this->belongsTo(Zone::class); }

    public function getFreeAttribute(): int { return $this->capacity - $this->occupied; }
}