<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gate extends Model
{
    protected $guarded = [];
    protected $hidden = ['qr_secret'];
    protected $casts = ['is_active' => 'boolean'];
}