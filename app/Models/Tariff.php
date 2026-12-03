<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tariff extends Model
{
    const UPDATED_AT = null; // tabel tariffs hanya punya created_at

    protected $guarded = [];
    protected $casts = ['effective_from' => 'date', 'effective_to' => 'date'];

    public function scopeCurrent($query, string $type = 'motor')
    {
        return $query->where('vehicle_type', $type)
            ->where('effective_from', '<=', today())
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', today()))
            ->latest('effective_from');
    }
}