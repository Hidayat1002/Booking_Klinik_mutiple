#!/usr/bin/env bash
# Jalankan setelah setup-sprint1.sh, di root project:  bash setup-sprint1b.sh
set -e
composer require laravel/socialite --no-interaction
mkdir -p app/Http/Middleware resources/views/auth

# ---------- Config Google ----------
grep -q "'google'" config/services.php || sed -i "s#^];#    'google' => [\n        'client_id' => env('GOOGLE_CLIENT_ID'),\n        'client_secret' => env('GOOGLE_CLIENT_SECRET'),\n        'redirect' => env('GOOGLE_REDIRECT_URI'),\n    ],\n];#" config/services.php
grep -q GOOGLE_CLIENT_ID .env || printf '\nGOOGLE_CLIENT_ID=\nGOOGLE_CLIENT_SECRET=\nGOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback\n' >> .env

# ---------- Migration: phone & password boleh kosong (untuk akun Google) ----------
cat > database/migrations/2026_10_02_000000_google_login_columns.php <<'EOF'
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) {
            $t->string('phone')->nullable()->change();
            $t->string('password')->nullable()->change();
            $t->string('google_id')->nullable()->unique()->after('email');
        });
    }
    public function down(): void {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('google_id'));
    }
};
EOF
sed -i "s/'phone', 'email', 'password', 'role'\]/'phone', 'email', 'google_id', 'password', 'role']/" app/Models/User.php

# ---------- Middleware: wajib punya no. HP (untuk reminder WhatsApp) ----------
cat > app/Http/Middleware/EnsurePhone.php <<'EOF'
<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class EnsurePhone {
    public function handle(Request $r, Closure $next) {
        if ($r->user() && !$r->user()->phone && !$r->routeIs('phone.*', 'logout')) return redirect()->route('phone.form');
        return $next($r);
    }
}
EOF

# ---------- AuthController (email/HP + Google) ----------
cat > app/Http/Controllers/AuthController.php <<'EOF'
<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller {
    public function registerForm() { return view('auth.register'); }
    public function register(Request $r) {
        $r->merge(['phone' => User::normalizePhone($r->phone ?? '')]);
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|digits_between:9,14|unique:users,phone',
            'password' => 'required|min:8',
        ], ['phone.unique' => 'Nomor HP sudah terdaftar.', 'email.unique' => 'Email sudah terdaftar.', 'password.min' => 'Kata sandi minimal 8 karakter.']);
        Auth::login(User::create($d));
        return redirect()->route('home');
    }
    public function loginForm() { return view('auth.login'); }
    public function login(Request $r) {
        $id = trim($r->login ?? '');
        $field = str_contains($id, '@') ? 'email' : 'phone';
        $val = $field === 'phone' ? User::normalizePhone($id) : $id;
        if (Auth::attempt([$field => $val, 'password' => $r->password], true)) {
            $r->session()->regenerate();
            return redirect()->intended(auth()->user()->role === 'patient' ? route('home') : '/admin');
        }
        return back()->withErrors(['login' => 'Email/nomor HP atau kata sandi salah.'])->withInput();
    }
    public function googleRedirect() { return Socialite::driver('google')->redirect(); }
    public function googleCallback() {
        $g = Socialite::driver('google')->user();
        $u = User::where('google_id', $g->getId())->orWhere('email', $g->getEmail())->first();
        if (!$u) $u = User::create(['name' => $g->getName(), 'email' => $g->getEmail(), 'google_id' => $g->getId()]);
        elseif (!$u->google_id) $u->update(['google_id' => $g->getId()]);
        Auth::login($u, true);
        return redirect()->route('home');
    }
    public function phoneForm() { return view('auth.phone'); }
    public function phoneSave(Request $r) {
        $r->merge(['phone' => User::normalizePhone($r->phone ?? '')]);
        $r->validate(['phone' => 'required|digits_between:9,14|unique:users,phone'], ['phone.unique' => 'Nomor HP sudah dipakai akun lain.']);
        $r->user()->update(['phone' => $r->phone]);
        return redirect()->route('home');
    }
    public function logout(Request $r) {
        Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
        return redirect()->route('login');
    }
}
EOF

# ---------- Routes ----------
cat > routes/web.php <<'EOF'
<?php
use App\Http\Controllers\{AuthController, BookingController, HomeController};
use App\Http\Middleware\EnsurePhone;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/daftar', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register']);
    Route::get('/masuk', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login']);
    Route::get('/auth/google', [AuthController::class, 'googleRedirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [AuthController::class, 'googleCallback']);
});
Route::middleware(['auth', EnsurePhone::class])->group(function () {
    Route::get('/lengkapi-hp', [AuthController::class, 'phoneForm'])->name('phone.form');
    Route::post('/lengkapi-hp', [AuthController::class, 'phoneSave'])->name('phone.save');
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/booking', [BookingController::class, 'services'])->name('booking.services');
    Route::get('/booking/layanan/{service}', [BookingController::class, 'pickSlot'])->name('booking.slots');
    Route::get('/booking/konfirmasi', [BookingController::class, 'confirm'])->name('booking.confirm');
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
    Route::get('/booking/{booking}/selesai', [BookingController::class, 'done'])->name('booking.done');
    Route::get('/jadwal', [BookingController::class, 'index'])->name('booking.index');
    Route::get('/jadwal/{booking}', [BookingController::class, 'show'])->name('booking.show');
    Route::post('/jadwal/{booking}/batal', [BookingController::class, 'cancel'])->name('booking.cancel');
});
EOF

# ---------- Layout responsif ----------
cat > resources/views/layouts/app.blade.php <<'EOF'
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Klinik Bidan Sehati</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="bg-blush font-sans text-neutral-800">
@guest
<div class="min-h-screen md:grid md:grid-cols-2">
  <div class="hidden bg-brand p-12 text-white md:flex md:flex-col md:justify-center">
    <h2 class="text-3xl font-bold">Klinik Bidan Sehati</h2>
    <p class="mt-3 max-w-sm text-sm opacity-90">Booking pemeriksaan, USG, dan KB dari rumah. Cek jadwal klinik, dapat pengingat, tanpa antre lama.</p>
  </div>
  <div class="mx-auto w-full max-w-md px-5 py-10 md:self-center">@yield('content')</div>
</div>
@endguest
@auth
<header class="hidden border-b bg-white md:block"><div class="mx-auto flex max-w-5xl items-center justify-between px-5 py-3">
  <a href="{{ route('home') }}" class="font-bold text-brand">Klinik Bidan Sehati</a>
  <nav class="flex items-center gap-6 text-sm">
    <a href="{{ route('home') }}" class="{{ request()->is('/') ? 'font-bold text-brand' : 'text-neutral-600' }}">Beranda</a>
    <a href="{{ route('booking.index') }}" class="{{ request()->is('jadwal*') ? 'font-bold text-brand' : 'text-neutral-600' }}">Jadwal Bunda</a>
    <span class="text-neutral-400">{{ auth()->user()->name }}</span>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-neutral-600">Keluar</button></form>
  </nav></div></header>
<main class="mx-auto w-full @yield('width', 'max-w-5xl') px-5 pb-24 pt-6 md:pb-10">
  @if(session('ok'))<div class="mb-3 rounded-lg bg-green-50 p-3 text-xs text-green-800">{{ session('ok') }}</div>@endif
  @yield('content')
</main>
<nav class="fixed bottom-0 left-0 flex w-full justify-around border-t bg-white py-2 text-[11px] md:hidden">
  <a href="{{ route('home') }}" class="px-4 py-1 {{ request()->is('/') ? 'font-bold text-brand' : 'text-neutral-500' }}">Beranda</a>
  <a href="{{ route('booking.index') }}" class="px-4 py-1 {{ request()->is('jadwal*') ? 'font-bold text-brand' : 'text-neutral-500' }}">Jadwal</a>
  <form method="POST" action="{{ route('logout') }}">@csrf<button class="px-4 py-1 text-neutral-500">Keluar</button></form>
</nav>
@endauth
</body></html>
EOF

# ---------- Halaman auth ----------
cat > resources/views/auth/_google.blade.php <<'EOF'
<div class="my-4 flex items-center gap-3 text-xs text-neutral-400"><span class="h-px flex-1 bg-neutral-200"></span>atau<span class="h-px flex-1 bg-neutral-200"></span></div>
<a href="{{ route('google.redirect') }}" class="flex w-full items-center justify-center gap-2 rounded-lg border bg-white py-3 text-sm font-semibold">
  <svg width="18" height="18" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.4 30.2 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.8 6C12.300 13.600 17.700 9.500 24 9.500z"/><path fill="#4285F4" d="M46.500 24.500c0-1.600-.1-3.100-.4-4.500H24v9h12.700c-.6 3-2.300 5.500-4.800 7.200l7.500 5.800c4.400-4.100 7.100-10.100 7.100-17.500z"/><path fill="#FBBC05" d="M10.400 28.700A14.500 14.500 0 0 1 9.500 24c0-1.600.3-3.200.9-4.700l-7.800-6A24 24 0 0 0 0 24c0 3.900.9 7.500 2.600 10.800l7.800-6.100z"/><path fill="#34A853" d="M24 48c6.200 0 11.500-2 15.300-5.600l-7.500-5.800c-2 1.400-4.700 2.300-7.800 2.300-6.300 0-11.600-4.100-13.500-9.800l-7.800 6C6.500 42.600 14.600 48 24 48z"/></svg>
  Lanjut dengan Google</a>
EOF
cat > resources/views/auth/register.blade.php <<'EOF'
@extends('layouts.app')
@section('content')
<p class="text-xs font-medium text-brand">Klinik Bidan Sehati</p>
<h1 class="mt-1 text-2xl font-bold">Buat akun</h1>
<p class="mb-5 text-xs text-neutral-500">Daftar untuk booking pemeriksaan, USG, dan KB tanpa antre lama.</p>
<form method="POST" class="space-y-3">@csrf
  <div><label class="text-xs">Nama lengkap</label><input name="name" value="{{ old('name') }}" class="input" autocomplete="name" placeholder="Contoh: Rina Putri"></div>
  <div><label class="text-xs">Email</label><input type="email" name="email" value="{{ old('email') }}" class="input" autocomplete="off" placeholder="nama@email.com"></div>
  <div><label class="text-xs">Nomor HP (WhatsApp, untuk pengingat)</label><input name="phone" value="{{ old('phone') }}" class="input" inputmode="tel" autocomplete="off" placeholder="0812 3456 7890"></div>
  <div><label class="text-xs">Kata sandi</label><input type="password" name="password" class="input" autocomplete="new-password" placeholder="Minimal 8 karakter"></div>
  @foreach($errors->all() as $e)<p class="text-xs text-red-600">{{ $e }}</p>@endforeach
  <button class="btn mt-4">Daftar</button>
</form>
@include('auth._google')
<p class="mt-4 text-center text-xs">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-brand">Masuk</a></p>
@endsection
EOF
cat > resources/views/auth/login.blade.php <<'EOF'
@extends('layouts.app')
@section('content')
<p class="text-xs font-medium text-brand">Klinik Bidan Sehati</p>
<h1 class="mt-1 text-2xl font-bold">Masuk</h1>
<p class="mb-5 text-xs text-neutral-500">Pakai email atau nomor HP yang sudah terdaftar.</p>
<form method="POST" class="space-y-3">@csrf
  <div><label class="text-xs">Email atau nomor HP</label><input name="login" value="{{ old('login') }}" class="input" autocomplete="username" placeholder="nama@email.com / 0812 3456 7890"></div>
  <div><label class="text-xs">Kata sandi</label><input type="password" name="password" class="input" autocomplete="current-password"></div>
  @error('login')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
  <button class="btn mt-4">Masuk</button>
</form>
@include('auth._google')
<p class="mt-4 text-center text-xs">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-brand">Daftar</a></p>
@endsection
EOF
cat > resources/views/auth/phone.blade.php <<'EOF'
@extends('layouts.app')
@section('width', 'max-w-lg')
@section('content')
<h1 class="text-xl font-bold">Lengkapi nomor HP</h1>
<p class="mb-5 mt-1 text-xs text-neutral-500">Nomor WhatsApp dipakai klinik untuk mengirim pengingat jadwal (H-3 dan H-1).</p>
<form method="POST" action="{{ route('phone.save') }}" class="space-y-3">@csrf
  <input name="phone" value="{{ old('phone') }}" class="input" inputmode="tel" placeholder="0812 3456 7890">
  @error('phone')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
  <button class="btn">Simpan</button>
</form>
@endsection
EOF

# ---------- Sesuaikan halaman lain untuk layar lebar ----------
for f in confirm done show; do grep -q "@section('width'" resources/views/booking/$f.blade.php || sed -i "1a @section('width', 'max-w-lg')" resources/views/booking/$f.blade.php; done
sed -i 's/<div class="space-y-3">/<div class="grid gap-3 md:grid-cols-3">/' resources/views/booking/services.blade.php
sed -i 's/grid grid-cols-4 gap-2/grid grid-cols-4 gap-2 md:grid-cols-8/' resources/views/booking/slots.blade.php

echo "Selesai. Lanjut: php artisan migrate && npm run dev"
