<?php

namespace App\Http\Controllers;

use App\Models\{Booking, Practitioner, User};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    /**
     * 'patients' = menu Pasien (owner & petugas)
     * 'users'    = menu Petugas (owner saja): hanya owner, petugas, bidan. Pasien TIDAK tampil di sini.
     */
    protected function mode(Request $r): string
    {
        return $r->routeIs('admin.users.*') ? 'users' : 'patients';
    }

    protected function base(string $mode): string
    {
        return $mode === 'users' ? 'admin.users' : 'admin.patients';
    }

    protected function roles(string $mode): array
    {
        return $mode === 'users' ? User::STAFF_ROLES : ['patient'];
    }

    /** Kembali ke daftar setelah simpan/hapus (di-override panel Super Admin). */
    protected function toList(string $mode): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route($this->base($mode) . '.index');
    }

    // Walau menebak ID, menu Pasien tidak bisa menyentuh akun petugas dan sebaliknya
    protected function ensureAllowed(Request $r, User $user): void
    {
        abort_unless(in_array($user->role, $this->roles($this->mode($r)), true), 404);
    }

    public function index(Request $r)
    {
        $mode = $this->mode($r);
        $tab  = $r->query('tab', 'active');
        // tab "blacklist" hanya ada di menu Pasien
        $tab  = in_array($tab, $mode === 'patients' ? ['trashed', 'blacklist'] : ['trashed'], true) ? $tab : 'active';

        $q = User::query()->whereIn('role', $this->roles($mode));
        $q->when($mode === 'patients', fn($w) => $w->withCount('bookings'), fn($w) => $w->with('practitioner'));

        if ($tab === 'trashed') {
            $q->onlyTrashed();
        }
        if ($tab === 'blacklist') {
            $q->where('is_blacklisted', true);
        }
        if ($mode === 'users' && $r->filled('role') && in_array($r->role, User::STAFF_ROLES, true)) {
            $q->where('role', $r->role);
        }
        if ($r->filled('q')) {
            $term = $r->q;
            $nik = User::normalizeNik($term);
            $q->where(function ($w) use ($term, $nik) {
                $w->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
                // NIK terenkripsi: dicari lewat hash, jadi hanya cocok jika diketik 16 digit utuh
                if (strlen($nik) === 16) $w->orWhere('nik_hash', User::hashNik($nik));
            });
        }

        $perPage = in_array((int) $r->query('per_page'), [10, 25, 50, 100], true) ? (int) $r->query('per_page') : 10;

        $counts = [];
        if ($mode === 'users') {
            $counts = User::whereIn('role', User::STAFF_ROLES)->selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role')->all();
        }

        return view('admin.users.index', [
            'mode'         => $mode,
            'base'         => $this->base($mode),
            'tab'          => $tab,
            'users'        => $q->orderBy('name')->paginate($perPage)->withQueryString(),
            'perPage'      => $perPage,
            'trashedCount' => User::onlyTrashed()->whereIn('role', $this->roles($mode))->count(),
            'blacklistCount' => $mode === 'patients' ? User::where('role', 'patient')->where('is_blacklisted', true)->count() : 0,
            'counts'       => $counts,
        ]);
    }

    /** Matriks hak akses per peran (halaman tampilan; aturannya dijaga oleh route middleware) */
    public function permissions()
    {
        return view('admin.users.permissions');
    }

    public function create(Request $r)
    {
        $mode = $this->mode($r);

        return view('admin.users.form', [
            'mode' => $mode, 'base' => $this->base($mode), 'user' => null,
            'freeBidan' => $mode === 'users' ? $this->unlinkedPractitioners() : collect(),
        ]);
    }

    public function store(Request $r)
    {
        $mode = $this->mode($r);
        $data = $this->validated($r, $mode);
        $data['role'] = $mode === 'users' ? $data['role'] : 'patient';

        if ($data['role'] === 'midwife' && ! $this->practitionerQuotaLeft()) {
            return back()->withInput()->withErrors(['role' => $this->quotaMessage()]);
        }

        $extra = array_intersect_key($data, array_flip(['title', 'link_practitioner']));
        $user = User::create(array_diff_key($data, $extra)); // kata sandi di-hash otomatis oleh cast di model

        if ($user->role === 'midwife') {
            $this->syncPractitioner($user, $extra);
        }

        return $this->toList($mode)->with('ok', "Akun {$user->name} dibuat.");
    }

    public function edit(Request $r, User $user)
    {
        $mode = $this->mode($r);
        $this->ensureAllowed($r, $user);

        return view('admin.users.form', [
            'mode' => $mode, 'base' => $this->base($mode), 'user' => $user->load('practitioner'),
            'freeBidan' => collect(),
        ]);
    }

    public function update(Request $r, User $user)
    {
        $mode = $this->mode($r);
        $this->ensureAllowed($r, $user);
        $data = $this->validated($r, $mode, $user);

        if ($mode !== 'users' || $user->id === $r->user()->id) {
            unset($data['role']); // peran akun sendiri tidak bisa diubah
        }
        if (empty($data['password'])) {
            unset($data['password']); // kosong = kata sandi lama dipertahankan
        }

        $newRole = $data['role'] ?? $user->role;
        if ($newRole === 'midwife' && $user->role !== 'midwife' && ! $this->practitionerQuotaLeft()) {
            return back()->withInput()->withErrors(['role' => $this->quotaMessage()]);
        }
        if ($newRole !== $user->role) {
            if ($user->role === 'owner' && $this->otherOwners($user) === 0) {
                return back()->withInput()->withErrors(['role' => 'Minimal harus ada satu Owner aktif.']);
            }
            if ($user->role === 'midwife' && ($n = $this->futureBookings($user))) {
                return back()->withInput()->withErrors(['role' => "Bidan ini masih punya {$n} booking aktif ke depan. Pindahkan atau batalkan dulu."]);
            }
        }

        $extra = array_intersect_key($data, array_flip(['title', 'link_practitioner']));
        $user->update(array_diff_key($data, $extra));
        $this->syncPractitioner($user->fresh(), $extra);

        return $this->toList($mode)->with('ok', "Akun {$user->name} diperbarui.");
    }

    public function destroy(Request $r, User $user)
    {
        $mode = $this->mode($r);
        $this->ensureAllowed($r, $user);
        abort_if($user->id === $r->user()->id, 403, 'Anda tidak bisa menghapus akun yang sedang dipakai.');

        if ($user->role === 'owner' && $this->otherOwners($user) === 0) {
            return back()->withErrors(['user' => 'Minimal harus ada satu Owner aktif.']);
        }
        if ($user->role === 'midwife' && ($n = $this->futureBookings($user))) {
            return back()->withErrors(['user' => "{$user->name} masih punya {$n} booking aktif ke depan. Pindahkan atau batalkan dulu."]);
        }

        // Booking aktif ke depan milik pasien dibatalkan supaya slotnya kembali terbuka
        $cancelled = Booking::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('booking_date', '>=', today())
            ->update(['status' => 'cancelled', 'cancel_reason' => 'Akun dihapus oleh ' . $r->user()->name]);

        if ($user->role === 'midwife' && $user->practitioner_id) {
            // jadwal praktik hilang dari pilihan pasien, riwayat booking & laporan tetap utuh
            Practitioner::whereKey($user->practitioner_id)->update(['is_active' => false]);
        }

        $user->delete(); // soft delete: baris tetap ada, kolom deleted_at terisi

        $note = $cancelled ? " {$cancelled} booking aktif dibatalkan." : '';

        return $this->toList($mode)->with('ok', "Akun {$user->name} dihapus.{$note}");
    }

    public function restore(Request $r, int $id)
    {
        $mode = $this->mode($r);
        $user = User::onlyTrashed()->whereIn('role', $this->roles($mode))->findOrFail($id);
        $user->restore();

        if ($user->role === 'midwife' && $user->practitioner_id) {
            Practitioner::withTrashed()->whereKey($user->practitioner_id)->update(['is_active' => true]);
        }

        return $this->toList($mode)
            ->with('ok', "Akun {$user->name} dipulihkan. Booking yang sempat dibatalkan tidak otomatis kembali.");
    }

    // ---------- Blacklist pasien (owner & petugas) ----------

    public function blacklist(Request $r, User $user)
    {
        $this->ensureAllowed($r, $user);

        $data = $r->validate(
            ['reason' => 'required|string|min:3|max:150'],
            ['reason.required' => 'Alasan blacklist wajib diisi.', 'reason.min' => 'Alasan blacklist terlalu pendek.', 'reason.max' => 'Alasan blacklist maksimal 150 karakter.']
        );

        $user->forceFill([
            'is_blacklisted'   => true,
            'blacklisted_at'   => now(),
            'blacklist_reason' => $data['reason'],
            'blacklisted_by'   => $r->user()->id,
        ])->save();

        // Booking yang sudah ada tidak dibatalkan otomatis; petugas diingatkan supaya memutuskan sendiri
        $active = Booking::where('user_id', $user->id)->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('booking_date', '>=', today())->count();
        $note = $active ? " PERHATIAN: masih ada {$active} booking aktif ke depan. Batalkan atau tolak manual bila perlu." : '';

        return back()->with('ok', "{$user->name} di-blacklist. Pasien ini tidak bisa membuat booking baru.{$note}");
    }

    public function unblacklist(Request $r, User $user)
    {
        $this->ensureAllowed($r, $user);

        $user->forceFill([
            'is_blacklisted'   => false,
            'blacklisted_at'   => null,
            'blacklist_reason' => null,
            'blacklisted_by'   => null,
        ])->save();

        return back()->with('ok', "Blacklist {$user->name} dibuka. Pasien bisa membuat booking lagi.");
    }

    // ---------- helpers ----------

    private function otherOwners(User $user): int
    {
        return User::where('role', 'owner')->where('id', '!=', $user->id)->count();
    }

    /** Booking aktif (menunggu/dikonfirmasi) ke depan milik bidan ini */
    private function futureBookings(User $user): int
    {
        if (! $user->practitioner_id) return 0;

        return Booking::where('practitioner_id', $user->practitioner_id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('booking_date', '>=', today())->count();
    }

    /** Data bidan lama (mis. dari seeder) yang belum punya akun login */
    protected function unlinkedPractitioners()
    {
        return Practitioner::where('is_active', true)
            ->whereNotIn('id', User::whereNotNull('practitioner_id')->pluck('practitioner_id'))
            ->orderBy('name')->get();
    }

    /** Akun bidan <-> data bidan (jadwal & booking) selalu dijaga sinkron */
    private function syncPractitioner(User $u, array $extra): void
    {
        if ($u->role === 'midwife') {
            $p = $u->practitioner_id ? Practitioner::withTrashed()->find($u->practitioner_id) : null;

            if (! $p && ! empty($extra['link_practitioner'])) {
                $p = $this->unlinkedPractitioners()->firstWhere('id', (int) $extra['link_practitioner']);
            }

            $p ??= new Practitioner();
            $p->fill([
                'name'      => $p->exists && ! empty($extra['link_practitioner']) ? $p->name : $u->name,
                'title'     => ($extra['title'] ?? null) ?: ($p->title ?: 'Bd.'),
                'is_active' => true,
            ])->save();
            if ($p->trashed()) $p->restore();

            if ((int) $u->practitioner_id !== (int) $p->id) {
                $u->forceFill(['practitioner_id' => $p->id])->save();
            }
        } elseif ($u->practitioner_id) {
            // sudah bukan bidan: data bidan dinonaktifkan, booking lama tetap utuh
            Practitioner::whereKey($u->practitioner_id)->update(['is_active' => false]);
            $u->forceFill(['practitioner_id' => null])->save();
        }
    }

    private function validated(Request $r, string $mode, ?User $user = null): array
    {
        $r->merge(['phone' => User::normalizePhone((string) $r->input('phone', '')), 'nik' => User::normalizeNik($r->input('nik')), 'employee_id' => strtoupper(trim((string) $r->input('employee_id', '')))]);

        $rules = [
            'name'     => 'required|string|max:100',
            'phone'    => ['required', 'digits_between:9,14', Rule::unique('users', 'phone')->where('clinic_id', \App\Support\Tenant::id())->ignore($user?->id)],
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')->where('clinic_id', \App\Support\Tenant::id())->ignore($user?->id)],
            'password' => $user ? ['nullable', 'string', 'min:8'] : ['required', 'string', 'min:8'],
        ];

        if ($mode === 'users') {
            // Menu Petugas: owner / petugas / bidan -> NIK Karyawan wajib (NIK 16 digit khusus pasien)
            $rules['employee_id'] = User::employeeIdRules($user?->id);
            $rules['role']  = ['required', Rule::in(User::STAFF_ROLES)];
            $rules['title'] = ['nullable', 'string', 'max:20'];
            $rules['link_practitioner'] = ['nullable', 'integer', \Illuminate\Validation\Rule::exists('practitioners', 'id')->where('clinic_id', \App\Support\Tenant::id())];
        } else {
            $rules += User::identityRules($user?->id, true);
        }

        return $r->validate($rules, User::IDENTITY_MESSAGES + User::EMPLOYEE_MESSAGES + [
            'phone.digits_between' => 'Nomor HP tidak valid (9-14 digit).',
            'phone.unique'         => 'Nomor HP sudah dipakai. Cek juga tab Dihapus.',
            'email.unique'         => 'Email sudah dipakai. Cek juga tab Dihapus.',
            'password.min'         => 'Kata sandi minimal 8 karakter.',
            'role.in'              => 'Peran harus Owner, Petugas, atau Bidan.',
        ]);
    }

    /** Batas jumlah bidan sesuai paket langganan klinik */
    private function practitionerQuotaLeft(): bool
    {
        $clinic = \App\Support\Tenant::clinic();

        return ! $clinic || $clinic->canAddPractitioner();
    }

    private function quotaMessage(): string
    {
        $plan = \App\Support\Tenant::clinic()?->plan;

        return "Batas bidan paket {$plan?->name} ({$plan?->practitioner_limit_label}) sudah tercapai. Hubungi TemuBunda untuk upgrade paket.";
    }
}
