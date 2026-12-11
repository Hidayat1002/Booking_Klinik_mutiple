<?php

namespace App\Models;

use App\Support\Tenant;
use Illuminate\Validation\Rule;
use App\Models\Concerns\BelongsToClinic;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, SoftDeletes, BelongsToClinic;

    const ROLE_LABELS = ['patient' => 'Pasien', 'staff' => 'Petugas', 'midwife' => 'Bidan', 'owner' => 'Owner', 'superadmin' => 'Super Admin'];

    /** Peran yang dikelola di menu Petugas (pasien punya menu sendiri) */
    const STAFF_ROLES = ['owner', 'staff', 'midwife'];

    protected $fillable = ['name', 'phone', 'nik', 'employee_id', 'birth_date', 'address', 'email', 'google_id', 'password', 'role', 'practitioner_id'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array
    {
        return ['password' => 'hashed', 'nik' => 'encrypted', 'birth_date' => 'date', 'is_blacklisted' => 'boolean', 'blacklisted_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // nik_hash selalu mengikuti nik: dipakai untuk cek unik & pencarian
        static::saving(function (User $u) {
            if ($u->isDirty('nik')) {
                $u->nik_hash = $u->nik ? self::hashNik($u->nik) : null;
            }
        });
    }

    public static function normalizeNik(?string $n): string
    {
        return preg_replace('/\D/', '', (string) $n);
    }

    public static function hashNik(string $nik): string
    {
        return hash_hmac('sha256', self::normalizeNik($nik), (string) config('app.key'));
    }

    /** 3273••••••••0001 — dipakai di daftar supaya NIK utuh tidak terpampang */
    public function getNikMaskedAttribute(): string
    {
        if (! $this->nik_hash) return '-';
        $n = (string) $this->nik;
        return substr($n, 0, 4) . str_repeat('•', max(0, strlen($n) - 8)) . substr($n, -4);
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date?->age;
    }

    /** Akun perlu melengkapi data? (pasien: HP + NIK + tgl lahir + alamat; petugas/admin: cukup HP) */
    public function needsProfile(): bool
    {
        if (! $this->phone) return true;
        if ($this->role === 'patient') return ! $this->nik_hash || ! $this->birth_date || ! $this->address;
        // owner / petugas / bidan: wajib NIK Karyawan (Super Admin platform dikecualikan)
        return in_array($this->role, self::STAFF_ROLES, true) && ! $this->employee_id;
    }

    /** Aturan NIK Karyawan: huruf/angka/titik/strip/garis miring, 3-30 karakter, unik per klinik */
    public static function employeeIdRules(?int $ignoreId = null): array
    {
        return [
            'required', 'string', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9][A-Za-z0-9._\-\/]*$/',
            Rule::unique('users', 'employee_id')->where('clinic_id', Tenant::id())->ignore($ignoreId),
        ];
    }

    public const EMPLOYEE_MESSAGES = [
        'employee_id.required' => 'NIK Karyawan wajib diisi.',
        'employee_id.min'      => 'NIK Karyawan minimal 3 karakter.',
        'employee_id.regex'    => 'NIK Karyawan hanya huruf, angka, titik, strip, atau garis miring.',
        'employee_id.unique'   => 'NIK Karyawan sudah dipakai petugas lain.',
    ];

    /** Aturan validasi data diri, dipakai register, lengkapi data, dan form admin */
    public static function identityRules(?int $ignoreId = null, bool $required = true): array
    {
        $req = $required ? 'required' : 'nullable';

        return [
            'nik' => [$req, 'digits:16', function ($attr, $value, $fail) use ($ignoreId) {
                $dupe = self::withTrashed()->where('nik_hash', self::hashNik($value))
                    ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))->exists();
                if ($dupe) $fail('NIK sudah terdaftar. Cek juga tab Dihapus.');
            }],
            'birth_date' => [$req, 'date_format:Y-m-d', 'before:today', 'after:1900-01-01'],
            'address'    => [$req, 'string', 'min:5', 'max:255'],
        ];
    }

    public const IDENTITY_MESSAGES = [
        'nik.required'           => 'NIK wajib diisi.',
        'nik.digits'             => 'NIK harus 16 digit angka.',
        'birth_date.required'    => 'Tanggal lahir wajib diisi.',
        'birth_date.date_format' => 'Format tanggal lahir tidak valid.',
        'birth_date.before'      => 'Tanggal lahir harus sebelum hari ini.',
        'birth_date.after'       => 'Tanggal lahir tidak masuk akal.',
        'address.required'       => 'Alamat wajib diisi.',
        'address.min'            => 'Alamat terlalu pendek.',
    ];
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function practitioner()
    {
        return $this->belongsTo(Practitioner::class)->withTrashed();
    }

    public function blacklistedBy()
    {
        return $this->belongsTo(self::class, 'blacklisted_by')->withTrashed();
    }

    /** Pasien yang di-blacklist tidak bisa membuat booking baru */
    public function isBlacklisted(): bool
    {
        return (bool) $this->is_blacklisted;
    }

    /**
     * Nama pemilik klinik (bidan) untuk keterangan di cetakan laporan: akun Owner aktif pertama.
     * Kalau data bidan terhubung, pakai gelar + nama bidan. Cadangan: CLINIC_LEADER di .env.
     */
    public static function ownerName(): string
    {
        $owner = self::where('role', 'owner')->with('practitioner')->orderBy('id')->first();

        if ($owner) {
            return $owner->practitioner?->full_name ?: $owner->name;
        }

        return (string) config('clinic.leader') ?: '-';
    }

    public function isPatient(): bool  { return $this->role === 'patient'; }
    public function isOwner(): bool    { return $this->role === 'owner'; }
    public function isMidwife(): bool  { return $this->role === 'midwife'; }

    /** Petugas / bidan / owner (semua yang bukan pasien) */
    public function isBackoffice(): bool
    {
        return in_array($this->role, self::STAFF_ROLES, true);
    }

    /** Ke mana akun ini diarahkan setelah login */
    public function homeRoute(): string
    {
        return match ($this->role) {
            'midwife'      => 'bidan.dashboard',
            'owner', 'staff' => 'admin.dashboard',
            default        => 'home',
        };
    }
    public function getRoleLabelAttribute(): string
    {
        return self::ROLE_LABELS[$this->role] ?? $this->role;
    }
    public static function normalizePhone(string $p): string
    {
        $p = preg_replace('/\D/', '', $p);
        if (str_starts_with($p, '62')) $p = '0' . substr($p, 2);
        if (str_starts_with($p, '8')) $p = '0' . $p;
        return $p;
    }
}
