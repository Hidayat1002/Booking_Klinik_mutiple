<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Practitioner extends Model
{
    use SoftDeletes, BelongsToClinic;
    protected $guarded = [];
    public function getFullNameAttribute(): string
    {
        return trim($this->title . ' ' . $this->name);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }
}
