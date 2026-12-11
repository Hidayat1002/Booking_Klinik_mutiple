<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Kelola akun satu klinik dari panel Super Admin.
 * Aturan simpan/hapus (validasi, kuota bidan, minimal satu Owner, booking) memakai
 * UserManagementController yang sama dengan menu klinik; di sini hanya tampilan & navigasi.
 */
class PlatformUserController extends UserManagementController
{
    public const GROUPS = [
        'admin'   => ['label' => 'Admin klinik', 'noun' => 'admin', 'roles' => ['owner'], 'desc' => 'Pemilik klinik: layanan, petugas, laporan, pengingat.'],
        'petugas' => ['label' => 'Petugas atau bidan', 'noun' => 'petugas', 'roles' => ['staff', 'midwife'], 'desc' => 'Booking harian, jadwal pasien, dan pelayanan.'],
        'pasien'  => ['label' => 'Pasien', 'noun' => 'pasien', 'roles' => ['patient'], 'desc' => 'Booking kunjungan dan melihat jadwal.'],
    ];

    private function group(): string
    {
        $g = (string) request('kelompok');

        return isset(self::GROUPS[$g]) ? $g : 'admin';
    }

    protected function mode(Request $r): string
    {
        return $this->group() === 'pasien' ? 'patients' : 'users';
    }

    protected function toList(string $mode): RedirectResponse
    {
        return redirect()->route('platform.users.index', ['kid' => Tenant::id(), 'kelompok' => $this->group()]);
    }

    // Route-model binding berjalan sebelum klinik dipasang, jadi kepemilikan dicek di sini
    protected function ensureAllowed(Request $r, User $user): void
    {
        abort_unless((int) $user->clinic_id === (int) Tenant::id(), 404);
        parent::ensureAllowed($r, $user);
    }

    public function index(Request $r)
    {
        $group = $this->group();
        $trashed = $r->query('tab') === 'trashed';

        $q = User::query()->whereIn('role', self::GROUPS[$group]['roles'])->orderBy('name');
        if ($trashed) {
            $q->onlyTrashed();
        }
        if ($term = trim((string) $r->query('q'))) {
            $q->where(fn($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"));
        }

        $counts = [];
        foreach (self::GROUPS as $key => $g) {
            $counts[$key] = User::whereIn('role', $g['roles'])->count();
        }

        return view('platform.users', [
            'clinic' => Tenant::clinic(), 'groups' => self::GROUPS, 'group' => $group, 'counts' => $counts,
            'trashed' => $trashed, 'q' => $term, 'users' => $q->paginate(15)->withQueryString(),
        ]);
    }

    public function create(Request $r)
    {
        return $this->formView(null);
    }

    public function edit(Request $r, User $user)
    {
        $this->ensureAllowed($r, $user);

        return $this->formView($user->load('practitioner'));
    }

    private function formView(?User $user)
    {
        $group = $this->group();

        return view('platform.user-form', [
            'clinic' => Tenant::clinic(), 'group' => $group, 'info' => self::GROUPS[$group], 'user' => $user,
            'freeBidan' => ! $user && $group === 'petugas' ? $this->unlinkedPractitioners() : collect(),
        ]);
    }
}
