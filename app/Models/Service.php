<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use SoftDeletes, BelongsToClinic;
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
}
