<?php

namespace App\Models\Concerns;

use App\Models\Clinic;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Data milik satu klinik: query otomatis difilter clinic_id klinik aktif,
 * dan clinic_id terisi otomatis saat data dibuat.
 */
trait BelongsToClinic
{
    protected static function bootBelongsToClinic(): void
    {
        static::addGlobalScope('clinic', function (Builder $q) {
            if ($id = Tenant::id()) {
                $q->where($q->getModel()->getTable() . '.clinic_id', $id);
            }
        });

        static::creating(function (Model $m) {
            if (! $m->clinic_id && Tenant::id()) {
                $m->clinic_id = Tenant::id();
            }
        });
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
