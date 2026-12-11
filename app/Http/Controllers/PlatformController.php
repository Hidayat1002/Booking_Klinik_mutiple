<?php

namespace App\Http\Controllers;

use App\Models\{Booking, Clinic, Plan, Subscription, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB};
use Illuminate\Validation\Rule;

/**
 * Dashboard pemilik platform TemuBunda: kelola klinik (tenant), paket langganan, dan pembayaran.
 * Berjalan tanpa klinik aktif (Tenant kosong), jadi query model melihat data SEMUA klinik.
 */
class PlatformController extends Controller
{
    // ===================== Pintu masuk =====================
    // Alur: Super Admin login dulu -> dashboard platform -> pilih klinik -> portal klinik -> login per peran.
    // Alamat utama tidak lagi menampilkan daftar klinik ke publik.
    public function landing()
    {
        $user = Auth::user();

        if ($user?->role === 'superadmin') {
            return redirect()->route('platform.dashboard');
        }

        // Sedang login sebagai akun klinik (Owner/Petugas/Bidan/Pasien): kembali ke kliniknya sendiri.
        // Jangan kirim ke login platform lewat middleware guest, itu membuat loop redirect.
        if ($user) {
            $clinic = $user->clinic;
            if ($clinic) {
                return redirect($clinic->url);
            }

            Auth::logout();
            session()->invalidate();
            session()->regenerateToken();
        }

        return redirect()->route('platform.login');
    }

    /** Super Admin membuka sebuah klinik: pilih pintu Admin / Petugas / Pasien, lalu login. */
    public function openClinic(int $id)
    {
        $clinic = Clinic::findOrFail($id);
        session(['from_platform' => true]);

        $doors = [];
        foreach (PlatformUserController::GROUPS as $key => $g) {
            $doors[$key] = $g + ['total' => User::where('clinic_id', $clinic->id)->whereIn('role', $g['roles'])->count()];
        }

        return view('platform.clinic-open', ['clinic' => $clinic, 'doors' => $doors]);
    }

    // ===================== Auth =====================
    public function loginForm()
    {
        // Tanpa middleware guest: akun klinik yang masih login tetap bisa membuka form ini untuk ganti ke Super Admin
        return Auth::user()?->role === 'superadmin'
            ? redirect()->route('platform.dashboard')
            : view('platform.login');
    }

    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required']);

        $r->session()->forget('impersonation');

        if (Auth::attempt(['email' => $d['email'], 'password' => $d['password'], 'role' => 'superadmin'], $r->boolean('remember'))) {
            $r->session()->regenerate();
            return redirect()->intended(route('platform.dashboard'));
        }

        return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->withInput($r->only('email'));
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('platform.login');
    }

    // ===================== Dashboard =====================
    public function dashboard()
    {
        $clinics = Clinic::with('plan')->get();
        $byStatus = $clinics->groupBy->effective_status->map->count();

        // Estimasi pendapatan per bulan (MRR): harga paket semua klinik yang sedang berlangganan aktif
        $mrr = $clinics->filter(fn($c) => $c->effective_status === 'active')->sum(fn($c) => (int) $c->plan?->price);

        // Pendapatan 6 bulan terakhir dari pembayaran berstatus lunas
        $months = collect(range(5, 0))->map(fn($i) => today()->startOfMonth()->subMonths($i));
        $paid = Subscription::where('status', 'paid')->where('paid_at', '>=', $months->first())->get()
            ->groupBy(fn($s) => $s->paid_at->format('Y-m'))->map->sum('amount');
        $revenue = $months->map(fn($m) => ['label' => $m->translatedFormat('M'), 'value' => (int) ($paid[$m->format('Y-m')] ?? 0)]);

        return view('platform.dashboard', [
            'totalClinics'  => $clinics->count(),
            'activeClinics' => (int) ($byStatus['active'] ?? 0) + (int) ($byStatus['trial'] ?? 0),
            'mrr'           => $mrr,
            'totalPatients' => User::where('role', 'patient')->count(),
            'bookingsMonth' => Booking::where('created_at', '>=', today()->startOfMonth())->count(),
            'byStatus'      => $byStatus,
            'revenue'       => $revenue,
            'latest'        => Clinic::with('plan')->latest('id')->take(5)->get(),
            'endingSoon'    => $clinics->filter(fn($c) => $c->isOperational() && $c->days_left !== null && $c->days_left <= 7)->sortBy('days_left'),
            'trialClinics'  => (int) ($byStatus['trial'] ?? 0),
            'expiredClinics' => $clinics->filter(fn($c) => $c->effective_status === 'expired')->values(),
            'allClinics'    => $clinics->sortBy('name')->values(),
        ]);
    }

    // ===================== Klinik =====================
    public function clinics(Request $r)
    {
        $q = Clinic::with('plan')->orderBy('name');
        if ($term = trim((string) $r->q)) {
            $q->where(fn($w) => $w->where('name', 'like', "%{$term}%")->orWhere('slug', 'like', "%{$term}%")->orWhere('city', 'like', "%{$term}%"));
        }

        $list = $q->get();
        if ($r->filled('status')) {
            $list = $list->filter(fn($c) => $c->effective_status === $r->status)->values();
        }

        return view('platform.clinics', ['clinics' => $list, 'q' => $term, 'status' => $r->status]);
    }

    public function clinicCreate()
    {
        return view('platform.clinic-form', ['clinic' => null, 'plans' => Plan::where('is_active', true)->orderBy('price')->get()]);
    }

    /**
     * Tambah klinik CEPAT: cukup nama klinik. Slug, paket, jam buka, dan masa uji coba terisi otomatis;
     * akun Owner opsional (email + nama, sandi dibuatkan). Sisanya bisa diubah lewat Edit.
     */
    public function clinicStore(Request $r)
    {
        $d = $r->validate([
            'name'           => 'required|string|max:120',
            'slug'           => ['nullable', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:clinics,slug', Rule::notIn(Clinic::RESERVED_SLUGS)],
            'city'           => 'nullable|string|max:80',
            'address'        => 'nullable|string|max:255',
            'about'          => 'nullable|string|max:1000',
            'clinic_code'    => 'nullable|max:30|unique:clinics,clinic_code',
            'phone'          => 'nullable|string|max:30',
            'plan_id'        => 'nullable|exists:plans,id',
            'status'         => ['nullable', Rule::in(['trial', 'active', 'suspended'])],
            'expires_at'     => 'nullable|date',
            'open_time'      => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'close_time'     => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/', 'after:open_time'],
            'closed_days'    => 'nullable|array',
            'closed_days.*'  => 'integer|between:1,7',
            'notes'          => 'nullable|string|max:500',
            // Owner: opsional. Kalau email diisi, nama wajib; HP & NIK Karyawan dilengkapi owner sendiri saat login pertama.
            'owner_email'    => 'nullable|email|max:150',
            'owner_name'     => 'nullable|required_with:owner_email|string|max:100',
            'owner_password' => 'nullable|min:8',
        ], self::SLUG_MESSAGES);

        $slug = $d['slug'] ?? null;
        if (! $slug) {   // otomatis dari nama; kalau bentrok -> -2, -3, ...
            $base = \Illuminate\Support\Str::slug($d['name']) ?: 'klinik';
            $slug = $base;
            for ($i = 2; in_array($slug, Clinic::RESERVED_SLUGS, true) || Clinic::where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
        }

        $status = $d['status'] ?? 'trial';
        $generated = null;

        $clinic = DB::transaction(function () use ($d, $slug, $status, &$generated) {
            $clinic = Clinic::create([
                'name'        => $d['name'],
                'slug'        => $slug,
                'city'        => $d['city'] ?? null,
                'address'     => $d['address'] ?? null,
                'phone'       => $d['phone'] ?? null,
                'about'       => $d['about'] ?? null,
                'clinic_code' => $d['clinic_code'] ?? null,
                'plan_id'     => $d['plan_id'] ?? Plan::where('is_active', true)->orderBy('price')->value('id'),
                'status'      => $status,
                'expires_at'  => $d['expires_at'] ?? ($status === 'trial' ? today()->addDays(14) : null),
                'open_time'   => $d['open_time'] ?? '08:00',
                'close_time'  => $d['close_time'] ?? '21:00',
                'closed_days' => $this->daysCsv($d['closed_days'] ?? []),
                'notes'       => $d['notes'] ?? null,
            ]);

            if (! empty($d['owner_email'])) {
                $generated = empty($d['owner_password']) ? \Illuminate\Support\Str::password(10, symbols: false) : null;
                $owner = new User(['name' => $d['owner_name'], 'email' => $d['owner_email'], 'password' => $d['owner_password'] ?? $generated, 'role' => 'owner']);
                $owner->clinic_id = $clinic->id;
                $owner->save();
            }

            return $clinic;
        });

        $msg = "Klinik {$clinic->name} dibuat dan sudah tampil di halaman depan. Alamat: {$clinic->url}.";
        if (! empty($d['owner_email'])) {
            $msg .= " Owner: {$d['owner_email']}" . ($generated ? " — sandi awal: {$generated} (catat, tidak ditampilkan lagi)" : '') . '. Owner melengkapi HP & NIK Karyawan saat login pertama.';
        } else {
            $msg .= ' Belum ada akun Owner: tambahkan lewat Edit, atau buat saat klinik siap.';
        }

        return redirect()->route('platform.clinics')->with('ok', $msg);
    }

    public function clinicEdit(int $id)
    {
        return view('platform.clinic-form', ['clinic' => Clinic::findOrFail($id), 'plans' => Plan::orderBy('price')->get()]);
    }

    public function clinicUpdate(Request $r, int $id)
    {
        $clinic = Clinic::findOrFail($id);
        $d = $r->validate($this->clinicRules() + [
            'slug'        => $this->slugRules($clinic->id),
            'clinic_code' => ['sometimes', 'required', 'max:30', Rule::unique('clinics', 'clinic_code')->ignore($clinic->id)],
        ], self::SLUG_MESSAGES);
        $d['closed_days'] = $this->daysCsv($d['closed_days'] ?? []);
        $clinic->update($d);

        return redirect()->route('platform.clinics')->with('ok', "Klinik {$clinic->name} diperbarui.");
    }

    public function clinicToggle(int $id)
    {
        $clinic = Clinic::findOrFail($id);
        $clinic->update(['status' => $clinic->status === 'suspended' ? 'active' : 'suspended']);

        return back()->with('ok', $clinic->status === 'suspended'
            ? "{$clinic->name} ditangguhkan: pasien & petugasnya tidak bisa membuka aplikasi."
            : "{$clinic->name} diaktifkan kembali.");
    }

    /** [7, 6] -> "6,7" ; kosong -> null */
    private function daysCsv(array $days): ?string
    {
        $days = collect($days)->map(fn($d) => (int) $d)->unique()->sort()->values();

        return $days->isEmpty() ? null : $days->implode(',');
    }

    private const SLUG_MESSAGES = ['slug.regex' => 'Slug hanya huruf kecil, angka, dan tanda hubung (contoh: klinik-anak-sehat).', 'slug.not_in' => 'Slug ini dipakai sistem, pilih yang lain.'];

    private function slugRules(?int $ignoreId = null): array
    {
        return ['required', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('clinics', 'slug')->ignore($ignoreId), Rule::notIn(Clinic::RESERVED_SLUGS)];
    }

    private function clinicRules(): array
    {
        return [
            'name'       => 'required|string|max:120',
            'city'       => 'nullable|string|max:80',
            'address'    => 'nullable|string|max:255',
            'about'      => 'nullable|string|max:1000',
            'phone'      => 'nullable|string|max:30',
            'plan_id'    => 'required|exists:plans,id',
            'status'     => ['required', Rule::in(['trial', 'active', 'suspended'])],
            'expires_at' => 'nullable|date',
            'open_time'  => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'close_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/', 'after:open_time'],
            'notes'      => 'nullable|string|max:500',
            'closed_days'   => 'nullable|array',
            'closed_days.*' => 'integer|between:1,7',
        ];
    }

    // ===================== Paket =====================
    public function plans()
    {
        return view('platform.plans', ['plans' => Plan::withCount('clinics')->orderBy('price')->get()]);
    }

    public function planUpdate(Request $r, int $id)
    {
        $plan = Plan::findOrFail($id);
        $plan->update($r->validate([
            'name'              => 'required|string|max:50',
            'price'             => 'required|integer|min:0|max:100000000',
            'max_practitioners' => 'nullable|integer|min:1|max:1000',
            'description'       => 'nullable|string|max:255',
        ]) + ['whatsapp_enabled' => $r->boolean('whatsapp_enabled'), 'is_active' => $r->boolean('is_active')]);

        return back()->with('ok', "Paket {$plan->name} diperbarui. Harga baru berlaku untuk pembayaran berikutnya.");
    }

    // ===================== Tagihan & pembayaran =====================
    public function payments()
    {
        return view('platform.payments', [
            'payments' => Subscription::with(['clinic', 'plan'])->latest('id')->take(50)->get(),
            'clinics'  => Clinic::with('plan')->orderBy('name')->get(),
            'plans'    => Plan::orderBy('price')->get(),
            'totalPaid' => (int) Subscription::where('status', 'paid')->sum('amount'),
        ]);
    }

    /** Catat pembayaran lunas -> masa aktif klinik diperpanjang otomatis */
    public function paymentStore(Request $r)
    {
        $d = $r->validate([
            'clinic_id' => 'required|exists:clinics,id',
            'plan_id'   => 'required|exists:plans,id',
            'months'    => ['required', Rule::in([1, 3, 6, 12])],
            'amount'    => 'nullable|integer|min:0',
            'note'      => 'nullable|string|max:255',
        ]);

        $clinic = Clinic::findOrFail($d['clinic_id']);
        $plan   = Plan::findOrFail($d['plan_id']);
        $months = (int) $d['months'];

        // Perpanjang dari tanggal berakhir saat ini (kalau belum lewat), bukan dari hari ini
        $start = ($clinic->expires_at && $clinic->expires_at->gte(today())) ? $clinic->expires_at->copy() : today();
        $end   = $start->copy()->addMonthsNoOverflow($months);

        DB::transaction(function () use ($clinic, $plan, $d, $months, $start, $end) {
            Subscription::create([
                'invoice_no'   => Subscription::nextInvoiceNo(),
                'clinic_id'    => $clinic->id,
                'plan_id'      => $plan->id,
                'months'       => $months,
                'amount'       => $d['amount'] ?? ($plan->price * $months),
                'period_start' => $start,
                'period_end'   => $end,
                'status'       => 'paid',
                'paid_at'      => now(),
                'note'         => $d['note'] ?? null,
            ]);
            $clinic->update(['plan_id' => $plan->id, 'status' => 'active', 'expires_at' => $end]);
        });

        return back()->with('ok', "Pembayaran {$clinic->name} dicatat. Aktif sampai {$end->translatedFormat('j F Y')}.");
    }

    // ===================== Log sistem =====================
    /** Baca log error terbaru (storage/logs/errors-*.log) supaya bug bisa dilihat tanpa buka server. */
    public function logs(Request $r)
    {
        $files = collect(glob(storage_path('logs/errors-*.log')) ?: [])->sortDesc()->values();
        $file  = $r->query('file') && $files->contains(fn($f) => basename($f) === $r->query('file'))
            ? storage_path('logs/' . basename($r->query('file'))) : $files->first();

        $entries = [];
        if ($file && is_file($file)) {
            $size = filesize($file);
            $raw  = file_get_contents($file, false, null, max(0, $size - 1_500_000)); // 1,5 MB terakhir
            foreach (array_reverse(preg_split('/(?=^\[\d{4}-\d\d-\d\d \d\d:\d\d:\d\d\] )/m', $raw, -1, PREG_SPLIT_NO_EMPTY)) as $chunk) {
                if (! preg_match('/^\[(.+?)\] \w+\.(\w+): (.*)/', $chunk, $m)) continue;
                $head = $m[3];
                $ctx = [];
                if (($p = strpos($head, ' {"')) !== false) {
                    $ctx = json_decode(substr($head, $p + 1), true) ?: [];
                    $head = substr($head, 0, $p);
                }
                $exception = (string) ($ctx['exception'] ?? '');
                $entries[] = [
                    'time' => $m[1], 'level' => $m[2], 'message' => $head, 'ctx' => $ctx,
                    'exception' => $exception !== '' ? $exception : null,
                    'trace' => trim(substr($chunk, strlen($m[0]))),
                ];
                if (count($entries) >= 100) break;
            }
        }

        return view('platform.logs', ['entries' => $entries, 'files' => $files->map(fn($f) => basename($f)), 'current' => $file ? basename($file) : null]);
    }
}
