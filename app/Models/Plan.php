<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $guarded = [];
    protected $casts = ['whatsapp_enabled' => 'boolean', 'is_active' => 'boolean'];

    public function clinics()
    {
        return $this->hasMany(Clinic::class);
    }

    public function getPractitionerLimitLabelAttribute(): string
    {
        return $this->max_practitioners ? $this->max_practitioners . ' bidan' : 'Bidan tanpa batas';
    }
}
