<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $guarded = [];
    protected $casts = ['period_start' => 'date', 'period_end' => 'date', 'paid_at' => 'datetime'];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public static function nextInvoiceNo(): string
    {
        $prefix = 'INV-' . now()->format('Ym') . '-';
        $n = self::where('invoice_no', 'like', $prefix . '%')->count() + 1;

        return $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}
