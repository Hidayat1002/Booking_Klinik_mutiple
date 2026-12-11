<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Schedule extends Model
{
    use SoftDeletes, BelongsToClinic;
    protected $guarded = [];
    public function practitioner()
    {
        return $this->belongsTo(Practitioner::class);
    }
}
