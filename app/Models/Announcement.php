<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $guarded = [];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function scopeActive($query)
    {
        return $query->where('starts_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->latest('starts_at');
    }

    public function dotColor(): string
    {
        return match ($this->level) {
            'warning' => '#FBBF24',
            'important' => '#FF6B7A',
            default => '#6ED4F0',
        };
    }
}