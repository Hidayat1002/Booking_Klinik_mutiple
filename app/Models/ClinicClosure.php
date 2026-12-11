<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClinicClosure extends Model
{
    use SoftDeletes, BelongsToClinic;
    protected $guarded = [];
    protected $casts = ['date' => 'date'];
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    } // pembuat
}
