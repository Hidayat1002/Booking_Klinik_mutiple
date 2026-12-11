<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClinic;
use Illuminate\Database\Eloquent\Model;

class ReminderLog extends Model
{
    use BelongsToClinic;
    protected $guarded = [];
    protected $casts = ['sent_at' => 'datetime'];

    public function booking()
    {
        return $this->belongsTo(Booking::class)->withTrashed();
    }

    public function rule()
    {
        return $this->belongsTo(ReminderRule::class, 'reminder_rule_id');
    }
}
