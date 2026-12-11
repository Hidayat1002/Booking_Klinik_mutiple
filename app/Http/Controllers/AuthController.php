<?php

namespace App\Http\Controllers;

use App\Models\{Clinic, User};
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function registerForm()
    {
        return view('auth.register');
    }
    public function register(Request $r)
    {
        $r->merge(['phone' => User::normalizePhone($r->phone ?? ''), 'nik' => User::normalizeNik($r->nik)]);
        $d = $r->validate(array_merge([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users', 'email')->where('clinic_id', Tenant::id())],
            'phone' => ['required', 'digits_between:9,14', Rule::unique('users', 'phone')->where('clinic_id', Tenant::id())],
            'password' => 'required|min:8',
        ], User::identityRules()), array_merge(User::IDENTITY_MESSAGES, [
            'phone.unique' => 'Nomor HP sudah terdaftar.', 'email.unique' => 'Email sudah terdaftar.', 'password.min' => 'Kata sandi minimal 8 karakter.',
        ]));
        Auth::login(User::create($d));
        return redirect()->route('home');
    }
    /** Pengelompokan peran untuk pintu masuk di portal klinik: ?sebagai=admin|petugas|pasien */
    public const LOGIN_GROUPS = [
        'admin'   => ['label' => 'Admin klinik', 'roles' => ['owner']],
        'petugas' => ['label' => 'Petugas atau bidan', 'roles' => ['staff', 'midwife']],
        'pasien'  => ['label' => 'Pasien', 'roles' => ['patient']],
    ];

    public function loginForm(Request $r)
    {
        $as = array_key_exists((string) $r->query('sebagai'), self::LOGIN_GROUPS) ? $r->query('sebagai') : null;

        return view('auth.login', ['as' => $as, 'asLabel' => $as ? self::LOGIN_GROUPS[$as]['label'] : null]);
    }
    public function login(Request $r)
    {
        $id = trim($r->login ?? '');
        $field = str_contains($id, '@') ? 'email' : 'phone';
        $val = $field === 'phone' ? User::normalizePhone($id) : $id;

        // Batasi tebak-tebakan kata sandi: 5 kali gagal per akun + IP, tunggu 1 menit
        $key = 'masuk|' . mb_strtolower($val) . '|' . $r->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['login' => 'Terlalu banyak percobaan. Coba lagi dalam ' . RateLimiter::availableIn($key) . ' detik.'])->withInput($r->only('login'));
        }

        // Akun Super Admin boleh lewat pintu "Admin klinik" di klinik mana pun, sebagai owner klinik itu
        if ($r->input('sebagai') === 'admin' && $field === 'email') {
            $admin = User::withoutGlobalScopes()->where('role', 'superadmin')->whereNull('deleted_at')->where('email', $val)->first();
            if ($admin && Hash::check((string) $r->password, (string) $admin->password)) {
                RateLimiter::clear($key);

                return $this->enterAsOwner($r, $admin);
            }
        }

        if (Auth::attempt([$field => $val, 'password' => $r->password], true)) {
            // Masuk lewat pintu tertentu (Admin / Petugas / Pasien): peran akun harus cocok
            $as = (string) $r->input('sebagai');
            if (isset(self::LOGIN_GROUPS[$as]) && ! in_array(auth()->user()->role, self::LOGIN_GROUPS[$as]['roles'], true)) {
                Auth::logout();

                return back()->withErrors(['login' => 'Akun ini bukan akun ' . strtolower(self::LOGIN_GROUPS[$as]['label']) . '. Pilih pintu masuk yang sesuai di halaman klinik.'])
                    ->withInput($r->only('login'));
            }

            RateLimiter::clear($key);
            $r->session()->regenerate();
            return redirect()->intended(route(auth()->user()->homeRoute()));
        }

        RateLimiter::hit($key, 60);

        // Akun yang dihapus (flag) tidak bisa login. Pesan khusus hanya muncul kalau
        // kata sandinya benar, supaya orang lain tidak bisa menebak akun yang pernah ada.
        $trashed = User::onlyTrashed()->where($field, $val)->first();
        if ($trashed && Hash::check((string) $r->password, (string) $trashed->password)) {
            return back()->withErrors(['login' => 'Akun Anda dinonaktifkan. Hubungi klinik.'])->withInput();
        }

        return back()->withErrors(['login' => 'Email/nomor HP atau kata sandi salah.'])->withInput();
    }

    /** Super Admin sudah membuktikan kata sandinya; masuk memakai akun Owner klinik ini. */
    private function enterAsOwner(Request $r, User $admin)
    {
        $owner = User::where('role', 'owner')->orderBy('id')->first();
        if (! $owner) {
            return back()->withErrors(['login' => 'Klinik ini belum punya akun Owner. Tambahkan lewat Super Admin, menu Kelola akun.'])->withInput($r->only('login'));
        }

        Auth::login($owner);                      // tanpa "ingat saya"
        $r->session()->forget('url.intended');
        $r->session()->put('impersonation', ['by' => $admin->id, 'as' => $owner->id]);
        Log::notice('Super Admin masuk sebagai owner klinik', ['by' => $admin->id, 'as' => $owner->id, 'clinic' => Tenant::clinic()?->slug]);

        return redirect()->route('admin.dashboard');
    }
    public function googleRedirect()
    {
        // Callback Google satu alamat tetap untuk semua klinik -> ingat klinik asal di sesi
        session(['google_clinic' => Tenant::clinic()?->slug]);

        return Socialite::driver('google')->redirect();
    }
    public function googleCallback()
    {
        $clinic = Clinic::where('slug', session('google_clinic'))->first();
        abort_unless($clinic && $clinic->isOperational(), 404, 'Klinik tidak ditemukan. Mulai masuk dari halaman klinik Anda.');
        Tenant::set($clinic); // sebelum query User, supaya akun terbatas pada klinik ini

        $g = Socialite::driver('google')->user();
        $u = User::withTrashed()->where('google_id', $g->getId())->orWhere('email', $g->getEmail())->first();

        if ($u && $u->trashed()) {
            return redirect()->route('login')->withErrors(['login' => 'Akun Anda dinonaktifkan. Hubungi klinik.']);
        }

        if (!$u) $u = User::create(['name' => $g->getName(), 'email' => $g->getEmail(), 'google_id' => $g->getId()]);
        elseif (!$u->google_id) $u->update(['google_id' => $g->getId()]);
        Auth::login($u, true);
        return redirect()->route('home');
    }
    public function profileForm(Request $r)
    {
        return view('auth.profile', ['user' => $r->user()]);
    }
    public function profileSave(Request $r)
    {
        $u = $r->user();
        $r->merge(['phone' => User::normalizePhone($r->phone ?? ''), 'nik' => User::normalizeNik($r->nik)]);

        $rules = ['phone' => ['required', 'digits_between:9,14', Rule::unique('users', 'phone')->where('clinic_id', Tenant::id())->ignore($u->id)]];
        if ($u->role === 'patient') {
            $rules += User::identityRules($u->id);
        } elseif (in_array($u->role, User::STAFF_ROLES, true)) {
            $r->merge(['employee_id' => strtoupper(trim((string) $r->employee_id))]);
            $rules['employee_id'] = User::employeeIdRules($u->id);
        }

        $u->update($r->validate($rules, array_merge(User::IDENTITY_MESSAGES, User::EMPLOYEE_MESSAGES, ['phone.unique' => 'Nomor HP sudah dipakai akun lain.'])));

        return redirect()->route('home');
    }
    public function logout(Request $r)
    {
        // Super Admin yang sedang "masuk sebagai": Keluar = kembali ke platform (akun klinik tidak ikut di-logout)
        if (\App\Support\Impersonation::active()) {
            return app(ImpersonationController::class)->stop($r);
        }

        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('login');
    }
}
