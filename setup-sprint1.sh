#!/usr/bin/env bash
# Jalankan di root project Laravel 12 baru:  bash setup-sprint1.sh
set -e
sed -i "s/'timezone' => 'UTC'/'timezone' => 'Asia\/Jakarta'/" config/app.php
sed -i 's/^APP_LOCALE=.*/APP_LOCALE=id/' .env
mkdir -p app/Http/Controllers resources/views/{layouts,auth,booking} database/seeders

# ---------- CSS (Tailwind 4 bawaan Laravel 12) ----------
cat > resources/css/app.css <<'EOF'
@import 'tailwindcss';
@source '../views/**/*.blade.php';
@theme {
  --color-brand: #c94c73;
  --color-blush: #fff7f8;
  --color-soft: #fbe4ea;
  --font-sans: 'Inter', ui-sans-serif, system-ui, sans-serif;
}
.btn { @apply block w-full rounded-lg bg-brand py-3 text-center text-sm font-semibold text-white; }
.btn-out { @apply block w-full rounded-lg border border-brand bg-white py-3 text-center text-sm font-semibold text-brand; }
.input { @apply w-full rounded-lg border border-neutral-200 bg-white px-3 py-2.5 text-sm; }
.card { @apply rounded-xl border border-neutral-100 bg-white p-4; }
.badge { @apply inline-block rounded-full bg-soft px-2 py-0.5 text-[11px] font-medium text-brand; }
EOF

# ---------- MIGRATION ----------
cat > database/migrations/2026_10_01_000000_create_clinic_tables.php <<'EOF'
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) {
            $t->string('phone')->unique()->after('name');
            $t->string('role')->default('patient')->after('password');
            $t->string('email')->nullable()->change();
        });
        Schema::create('practitioners', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('title')->nullable(); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('services', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->text('description')->nullable(); $t->unsignedInteger('price');
            $t->unsignedSmallInteger('duration_minutes')->default(15); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('schedules', function (Blueprint $t) {
            $t->id(); $t->foreignId('practitioner_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('day_of_week'); // 1=Senin ... 7=Minggu
            $t->time('start_time'); $t->time('end_time');
            $t->unsignedSmallInteger('slot_minutes')->default(60); $t->unsignedSmallInteger('quota_per_slot')->default(1); $t->timestamps();
        });
        Schema::create('clinic_closures', function (Blueprint $t) {
            $t->id(); $t->date('date'); $t->string('reason')->nullable(); $t->timestamps();
        });
        Schema::create('announcements', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->text('body'); $t->timestamp('published_at')->nullable(); $t->timestamps();
        });
        Schema::create('bookings', function (Blueprint $t) {
            $t->id(); $t->string('code')->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_id')->constrained();
            $t->foreignId('practitioner_id')->constrained();
            $t->date('booking_date'); $t->time('booking_time');
            $t->string('status')->default('pending'); // pending|confirmed|cancelled|checked_in|done
            $t->string('cancel_reason')->nullable(); $t->string('note')->nullable(); $t->timestamps();
            $t->index(['booking_date', 'booking_time']);
        });
    }
    public function down(): void {
        foreach (['bookings','announcements','clinic_closures','schedules','services','practitioners'] as $x) Schema::dropIfExists($x);
    }
};
EOF

# ---------- MODELS ----------
cat > app/Models/User.php <<'EOF'
<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable {
    use Notifiable;
    protected $fillable = ['name', 'phone', 'email', 'password', 'role'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array { return ['password' => 'hashed']; }
    public function bookings() { return $this->hasMany(Booking::class); }
    public static function normalizePhone(string $p): string {
        $p = preg_replace('/\D/', '', $p);
        if (str_starts_with($p, '62')) $p = '0' . substr($p, 2);
        if (str_starts_with($p, '8')) $p = '0' . $p;
        return $p;
    }
}
EOF
cat > app/Models/Practitioner.php <<'EOF'
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Practitioner extends Model { protected $guarded = []; public function schedules() { return $this->hasMany(Schedule::class); } }
EOF
cat > app/Models/Service.php <<'EOF'
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Service extends Model { protected $guarded = []; }
EOF
cat > app/Models/Schedule.php <<'EOF'
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Schedule extends Model { protected $guarded = []; public function practitioner() { return $this->belongsTo(Practitioner::class); } }
EOF
cat > app/Models/ClinicClosure.php <<'EOF'
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicClosure extends Model { protected $guarded = []; protected $casts = ['date' => 'date']; }
EOF
cat > app/Models/Announcement.php <<'EOF'
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Announcement extends Model { protected $guarded = []; protected $casts = ['published_at' => 'datetime']; }
EOF
cat > app/Models/Booking.php <<'EOF'
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model {
    protected $guarded = [];
    protected $casts = ['booking_date' => 'date'];
    const LABELS = ['pending' => 'Menunggu konfirmasi', 'confirmed' => 'Dikonfirmasi', 'cancelled' => 'Dibatalkan', 'checked_in' => 'Check-in', 'done' => 'Selesai'];
    public function service() { return $this->belongsTo(Service::class); }
    public function practitioner() { return $this->belongsTo(Practitioner::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function getTimeShortAttribute(): string { return substr($this->booking_time, 0, 5); }
    public function getStatusLabelAttribute(): string { return self::LABELS[$this->status] ?? $this->status; }
    public function getCanChangeAttribute(): bool { // batal/reschedule paling lambat H-1
        return in_array($this->status, ['pending', 'confirmed']) && $this->booking_date->isAfter(today());
    }
}
EOF

# ---------- SEEDER ----------
cat > database/seeders/DatabaseSeeder.php <<'EOF'
<?php
namespace Database\Seeders;
use App\Models\{Announcement, Practitioner, Schedule, Service, User};
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder {
    public function run(): void {
        User::create(['name' => 'Admin Klinik', 'phone' => '081200000000', 'password' => 'admin12345', 'role' => 'admin']);
        $sari = Practitioner::create(['name' => 'Sari', 'title' => 'Bd.']);
        Practitioner::create(['name' => 'Ani', 'title' => 'Bd.']);
        Service::create(['name' => 'Pemeriksaan kehamilan', 'description' => 'Cek rutin kehamilan bersama bidan', 'price' => 75000, 'duration_minutes' => 20]);
        Service::create(['name' => 'USG kehamilan', 'description' => 'Pemeriksaan USG bersama dokter rekan', 'price' => 200000, 'duration_minutes' => 30]);
        Service::create(['name' => 'Layanan KB', 'description' => 'Konsultasi dan layanan kontrasepsi', 'price' => 50000, 'duration_minutes' => 15]);
        foreach ([1, 2, 3, 4, 5] as $d) Schedule::create(['practitioner_id' => $sari->id, 'day_of_week' => $d, 'start_time' => '08:00', 'end_time' => '16:00', 'slot_minutes' => 60, 'quota_per_slot' => 1]);
        Schedule::create(['practitioner_id' => $sari->id, 'day_of_week' => 6, 'start_time' => '08:00', 'end_time' => '12:00', 'slot_minutes' => 60, 'quota_per_slot' => 1]);
        Announcement::create(['title' => 'Perubahan jadwal USG', 'body' => 'Selama bulan ini layanan USG dibuka pukul 13.00-16.00.', 'published_at' => now()]);
    }
}
EOF

# ---------- CONTROLLERS ----------
cat > app/Http/Controllers/AuthController.php <<'EOF'
<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller {
    public function registerForm() { return view('auth.register'); }
    public function register(Request $r) {
        $r->merge(['phone' => User::normalizePhone($r->phone ?? '')]);
        $d = $r->validate([
            'name' => 'required|string|max:100', 'phone' => 'required|digits_between:9,14|unique:users,phone',
            'email' => 'nullable|email', 'password' => 'required|min:8',
        ], ['phone.unique' => 'Nomor HP sudah terdaftar.', 'password.min' => 'Kata sandi minimal 8 karakter.']);
        Auth::login(User::create($d));
        return redirect()->route('home');
    }
    public function loginForm() { return view('auth.login'); }
    public function login(Request $r) {
        $phone = User::normalizePhone($r->phone ?? '');
        if (Auth::attempt(['phone' => $phone, 'password' => $r->password], true)) {
            $r->session()->regenerate();
            return redirect()->intended(auth()->user()->role === 'patient' ? route('home') : '/admin');
        }
        return back()->withErrors(['phone' => 'Nomor HP atau kata sandi salah.'])->withInput();
    }
    public function logout(Request $r) {
        Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
        return redirect()->route('login');
    }
}
EOF
cat > app/Http/Controllers/HomeController.php <<'EOF'
<?php
namespace App\Http\Controllers;
use App\Models\{Announcement, Booking, ClinicClosure, Schedule};

class HomeController extends Controller {
    public function index() {
        $now = now();
        $s = Schedule::where('day_of_week', $now->dayOfWeekIso)->orderBy('start_time')->get();
        $open = $s->isNotEmpty() && !ClinicClosure::whereDate('date', today())->exists()
            && $now->format('H:i') >= substr($s->min('start_time'), 0, 5) && $now->format('H:i') < substr($s->max('end_time'), 0, 5);
        $hours = $s->isNotEmpty() ? substr($s->min('start_time'), 0, 5) . ' - ' . substr($s->max('end_time'), 0, 5) . ' WIB' : 'Libur hari ini';
        $next = Booking::with('service')->where('user_id', auth()->id())
            ->whereIn('status', ['pending', 'confirmed'])->whereDate('booking_date', '>=', today())
            ->orderBy('booking_date')->orderBy('booking_time')->first();
        $announcement = Announcement::whereNotNull('published_at')->latest('published_at')->first();
        return view('home', compact('open', 'hours', 'next', 'announcement'));
    }
}
EOF
cat > app/Http/Controllers/BookingController.php <<'EOF'
<?php
namespace App\Http\Controllers;
use App\Models\{Booking, ClinicClosure, Schedule, Service};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookingController extends Controller {
    public static function slots(string $date): array {
        $d = Carbon::parse($date); $out = [];
        if (ClinicClosure::whereDate('date', $d)->exists()) return [];
        foreach (Schedule::where('day_of_week', $d->dayOfWeekIso)->get() as $s) {
            $end = Carbon::parse($d->toDateString() . ' ' . $s->end_time);
            for ($t = Carbon::parse($d->toDateString() . ' ' . $s->start_time); $t->lt($end); $t->addMinutes($s->slot_minutes)) {
                $time = $t->format('H:i');
                $used = Booking::whereDate('booking_date', $d)->whereTime('booking_time', $time)
                    ->where('practitioner_id', $s->practitioner_id)->where('status', '!=', 'cancelled')->count();
                $left = $t->isPast() ? 0 : max(0, $s->quota_per_slot - $used);
                $out[$time] = ['left' => $left, 'practitioner_id' => $s->practitioner_id];
            }
        }
        ksort($out); return $out;
    }
    public function services() { return view('booking.services', ['services' => Service::where('is_active', true)->get()]); }
    public function pickSlot(Service $service, Request $r) {
        $date = $r->query('date', today()->toDateString());
        return view('booking.slots', ['service' => $service, 'date' => $date, 'slots' => self::slots($date)]);
    }
    private function resolve(Request $r): array {
        $r->validate(['service' => 'required|exists:services,id', 'date' => 'required|date|after_or_equal:today', 'time' => 'required|date_format:H:i']);
        $slot = self::slots($r->date)[$r->time] ?? null;
        abort_unless($slot && $slot['left'] > 0, 422, 'Slot sudah penuh, silakan pilih jam lain.');
        return [Service::findOrFail($r->service), $slot];
    }
    public function confirm(Request $r) {
        [$service, $slot] = $this->resolve($r);
        return view('booking.confirm', ['service' => $service, 'date' => $r->date, 'time' => $r->time, 'practitioner' => \App\Models\Practitioner::find($slot['practitioner_id'])]);
    }
    public function store(Request $r) {
        [$service, $slot] = $this->resolve($r);
        $b = Booking::create([
            'code' => 'BK-' . strtoupper(Str::random(6)), 'user_id' => auth()->id(), 'service_id' => $service->id,
            'practitioner_id' => $slot['practitioner_id'], 'booking_date' => $r->date, 'booking_time' => $r->time,
        ]);
        return redirect()->route('booking.done', $b);
    }
    public function done(Booking $booking) { abort_unless($booking->user_id === auth()->id(), 403); return view('booking.done', ['b' => $booking->load('service')]); }
    public function index() {
        $q = Booking::with('service')->where('user_id', auth()->id());
        $upcoming = (clone $q)->whereIn('status', ['pending', 'confirmed'])->whereDate('booking_date', '>=', today())->orderBy('booking_date')->orderBy('booking_time')->get();
        $history = (clone $q)->whereNotIn('id', $upcoming->pluck('id'))->latest('booking_date')->take(10)->get();
        return view('booking.index', compact('upcoming', 'history'));
    }
    public function show(Booking $booking) { abort_unless($booking->user_id === auth()->id(), 403); return view('booking.show', ['b' => $booking->load('service', 'practitioner')]); }
    public function cancel(Request $r, Booking $booking) {
        abort_unless($booking->user_id === auth()->id() && $booking->can_change, 403, 'Pembatalan paling lambat H-1.');
        $booking->update(['status' => 'cancelled', 'cancel_reason' => $r->reason ?: 'Lainnya']);
        return redirect()->route('booking.index')->with('ok', 'Booking dibatalkan. Slot dilepas untuk pasien lain.');
    }
}
EOF

# ---------- ROUTES ----------
cat > routes/web.php <<'EOF'
<?php
use App\Http\Controllers\{AuthController, BookingController, HomeController};
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/daftar', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register']);
    Route::get('/masuk', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login']);
});
Route::middleware('auth')->group(function () {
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

# ---------- VIEWS ----------
cat > resources/views/layouts/app.blade.php <<'EOF'
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Klinik Bidan Sehati</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="bg-neutral-200 font-sans text-neutral-800">
<div class="mx-auto min-h-screen max-w-md bg-blush px-5 pt-6 {{ auth()->check() ? 'pb-24' : 'pb-8' }}">
  @if(session('ok'))<div class="mb-3 rounded-lg bg-green-50 p-3 text-xs text-green-800">{{ session('ok') }}</div>@endif
  @yield('content')
</div>
@auth
<nav class="fixed bottom-0 left-1/2 flex w-full max-w-md -translate-x-1/2 justify-around border-t bg-white py-2 text-[11px]">
  @foreach([['home','Beranda','/'],['booking.index','Jadwal','jadwal*']] as [$r,$l,$p])
    <a href="{{ route($r) }}" class="px-4 py-1 {{ request()->is($p) ? 'font-bold text-brand' : 'text-neutral-500' }}">{{ $l }}</a>
  @endforeach
  <form method="POST" action="{{ route('logout') }}">@csrf<button class="px-4 py-1 text-neutral-500">Keluar</button></form>
</nav>
@endauth
</body></html>
EOF
cat > resources/views/auth/register.blade.php <<'EOF'
@extends('layouts.app')
@section('content')
<p class="text-xs font-medium text-brand">Klinik Bidan Sehati</p>
<h1 class="mt-1 text-2xl font-bold">Buat akun</h1>
<p class="mb-5 text-xs text-neutral-500">Daftar untuk booking pemeriksaan, USG, dan KB tanpa antre lama.</p>
<form method="POST" class="space-y-3">@csrf
  <div><label class="text-xs">Nama lengkap</label><input name="name" value="{{ old('name') }}" class="input" placeholder="Contoh: Rina Putri"></div>
  <div><label class="text-xs">Nomor HP (WhatsApp)</label><input name="phone" value="{{ old('phone') }}" class="input" inputmode="tel" placeholder="0812 3456 7890"></div>
  <div><label class="text-xs">Email (opsional)</label><input name="email" value="{{ old('email') }}" class="input" placeholder="nama@email.com"></div>
  <div><label class="text-xs">Kata sandi</label><input type="password" name="password" class="input" placeholder="Minimal 8 karakter"></div>
  @foreach($errors->all() as $e)<p class="text-xs text-red-600">{{ $e }}</p>@endforeach
  <button class="btn mt-4">Daftar</button>
</form>
<p class="mt-4 text-center text-xs">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-brand">Masuk</a></p>
@endsection
EOF
cat > resources/views/auth/login.blade.php <<'EOF'
@extends('layouts.app')
@section('content')
<p class="text-xs font-medium text-brand">Klinik Bidan Sehati</p>
<h1 class="mt-1 text-2xl font-bold">Masuk</h1>
<p class="mb-5 text-xs text-neutral-500">Gunakan nomor HP yang sudah terdaftar.</p>
<form method="POST" class="space-y-3">@csrf
  <div><label class="text-xs">Nomor HP</label><input name="phone" value="{{ old('phone') }}" class="input" inputmode="tel" placeholder="0812 3456 7890"></div>
  <div><label class="text-xs">Kata sandi</label><input type="password" name="password" class="input"></div>
  @error('phone')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
  <button class="btn mt-4">Masuk</button>
</form>
<p class="mt-4 text-center text-xs">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-brand">Daftar</a></p>
@endsection
EOF
cat > resources/views/home.blade.php <<'EOF'
@extends('layouts.app')
@section('content')
<p class="text-xs text-neutral-500">Selamat pagi,</p>
<h1 class="mb-4 text-xl font-bold">{{ auth()->user()->name }}</h1>
<div class="card mb-3 flex items-center justify-between">
  <div><p class="text-[11px] text-neutral-500">Status klinik hari ini</p><p class="font-bold">{{ $hours }}</p></div>
  <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $open ? 'bg-green-100 text-green-700' : 'bg-neutral-100 text-neutral-500' }}">{{ $open ? 'Buka' : 'Tutup' }}</span>
</div>
@if($next)
<a href="{{ route('booking.show', $next) }}" class="mb-3 block rounded-xl bg-brand p-4 text-white">
  <p class="text-[11px] opacity-80">Kunjungan berikutnya</p>
  <p class="text-lg font-bold">{{ $next->service->name }}</p>
  <p class="text-xs">{{ $next->booking_date->translatedFormat('l, j M Y') }} · {{ $next->time_short }} WIB</p>
  <span class="mt-2 inline-block rounded-full bg-white/20 px-2 py-0.5 text-[11px]">{{ $next->status_label }}</span>
</a>
@endif
<a href="{{ route('booking.services') }}" class="btn mb-5">+ Booking kunjungan</a>
@if($announcement)
<h2 class="mb-2 text-sm font-bold">Pengumuman klinik</h2>
<div class="rounded-xl bg-amber-50 p-4"><p class="text-xs font-bold text-amber-800">{{ $announcement->title }}</p><p class="mt-1 text-xs text-amber-900">{{ $announcement->body }}</p></div>
@endif
@endsection
EOF
cat > resources/views/booking/services.blade.php <<'EOF'
@extends('layouts.app')
@section('content')
<a href="{{ route('home') }}" class="text-xs text-brand">‹ Kembali</a>
<p class="mt-3 text-[11px] text-neutral-500">Langkah 1 dari 3</p>
<h1 class="mb-4 text-xl font-bold">Pilih layanan</h1>
<div class="space-y-3">
@foreach($services as $s)
  <a href="{{ route('booking.slots', $s) }}" class="card block">
    <p class="font-bold">{{ $s->name }}</p><p class="text-xs text-neutral-500">{{ $s->description }}</p>
    <p class="mt-1 text-sm font-bold text-brand">Rp{{ number_format($s->price, 0, ',', '.') }} <span class="text-[11px] font-normal text-neutral-500">· ± {{ $s->duration_minutes }} menit</span></p>
  </a>
@endforeach
</div>
<p class="mt-4 text-[11px] text-neutral-500">Harga dapat berubah sesuai tindakan di klinik.</p>
@endsection
EOF
cat > resources/views/booking/slots.blade.php <<'EOF'
@extends('layouts.app')
@section('content')
<a href="{{ route('booking.services') }}" class="text-xs text-brand">‹ Kembali</a>
<p class="mt-3 text-[11px] text-neutral-500">Langkah 2 dari 3</p>
<h1 class="text-xl font-bold">Pilih tanggal & jam</h1>
<p class="mb-3 rounded-lg bg-soft px-3 py-2 text-xs text-brand">{{ $service->name }}</p>
<div class="mb-4 flex gap-2 overflow-x-auto">
@foreach(range(0, 6) as $i) @php $d = today()->addDays($i); @endphp
  <a href="{{ route('booking.slots', [$service, 'date' => $d->toDateString()]) }}"
     class="w-14 shrink-0 rounded-lg border py-2 text-center text-xs {{ $d->toDateString() === $date ? 'bg-brand text-white' : 'bg-white' }}">
    {{ $d->translatedFormat('D') }}<br><b class="text-base">{{ $d->day }}</b></a>
@endforeach
</div>
@if(!$slots)<p class="rounded-lg bg-neutral-100 p-3 text-xs">Klinik tidak praktik pada tanggal ini. Pilih tanggal lain.</p>@endif
<form method="GET" action="{{ route('booking.confirm') }}">
  <input type="hidden" name="service" value="{{ $service->id }}"><input type="hidden" name="date" value="{{ $date }}">
  <div class="grid grid-cols-4 gap-2">
  @foreach($slots as $time => $s)
    <label><input type="radio" name="time" value="{{ $time }}" class="peer sr-only" required @disabled($s['left'] < 1)>
      <span class="block rounded-lg border bg-white py-2 text-center text-xs peer-checked:bg-brand peer-checked:text-white peer-disabled:bg-neutral-100 peer-disabled:text-neutral-300">{{ $time }}</span></label>
  @endforeach
  </div>
  @if($slots)<button class="btn mt-6">Lanjut</button>@endif
</form>
@endsection
EOF
cat > resources/views/booking/confirm.blade.php <<'EOF'
@extends('layouts.app')
@section('content')
<a href="{{ route('booking.slots', [$service, 'date' => $date]) }}" class="text-xs text-brand">‹ Kembali</a>
<p class="mt-3 text-[11px] text-neutral-500">Langkah 3 dari 3</p>
<h1 class="mb-4 text-xl font-bold">Konfirmasi booking</h1>
<div class="card space-y-2 text-sm">
  @foreach([['Layanan', $service->name], ['Tanggal', \Carbon\Carbon::parse($date)->translatedFormat('l, j M Y')], ['Jam', $time . ' WIB'], ['Bidan', $practitioner->title . ' ' . $practitioner->name], ['Estimasi biaya', 'Rp' . number_format($service->price, 0, ',', '.')]] as [$k, $v])
    <div class="flex justify-between"><span class="text-neutral-500">{{ $k }}</span><b>{{ $v }}</b></div>
  @endforeach
</div>
<div class="mt-3 rounded-lg bg-green-50 p-3 text-xs text-green-800"><b>Reminder otomatis</b><br>Pengingat dikirim via WhatsApp H-3 dan H-1 sebelum jadwal.</div>
<p class="mt-3 text-[11px] text-neutral-500">Booking dapat diubah atau dibatalkan paling lambat H-1.</p>
<form method="POST" action="{{ route('booking.store') }}" class="mt-6 space-y-2">@csrf
  <input type="hidden" name="service" value="{{ $service->id }}"><input type="hidden" name="date" value="{{ $date }}"><input type="hidden" name="time" value="{{ $time }}">
  <button class="btn">Kirim booking</button>
  <a href="{{ route('booking.slots', [$service, 'date' => $date]) }}" class="btn-out">Ubah jadwal</a>
</form>
@endsection
EOF
cat > resources/views/booking/done.blade.php <<'EOF'
@extends('layouts.app')
@section('content')
<div class="pt-16 text-center">
  <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-green-100 text-3xl text-green-600">✓</div>
  <h1 class="text-xl font-bold">Booking terkirim</h1>
  <span class="badge mt-2">{{ $b->status_label }}</span>
  <p class="mx-auto mt-3 max-w-xs text-xs text-neutral-500">Klinik akan mengecek slot dan mengonfirmasi booking Anda.</p>
</div>
<div class="card mt-6 space-y-1 text-sm">
  <div class="flex justify-between"><span class="text-neutral-500">Layanan</span><b>{{ $b->service->name }}</b></div>
  <div class="flex justify-between"><span class="text-neutral-500">Jadwal</span><b>{{ $b->booking_date->translatedFormat('D, j M') }} · {{ $b->time_short }}</b></div>
  <div class="flex justify-between"><span class="text-neutral-500">Kode booking</span><b>{{ $b->code }}</b></div>
</div>
<div class="mt-8 space-y-2"><a href="{{ route('booking.index') }}" class="btn">Lihat Jadwal Bunda</a><a href="{{ route('home') }}" class="block py-2 text-center text-xs font-semibold text-brand">Kembali ke beranda</a></div>
@endsection
EOF
cat > resources/views/booking/index.blade.php <<'EOF'
@extends('layouts.app')
@section('content')
<h1 class="text-xl font-bold">Jadwal Bunda</h1>
<p class="mb-4 text-xs text-neutral-500">Semua jadwal kunjungan Bunda di satu tempat.</p>
<h2 class="mb-2 text-sm font-bold">Akan datang</h2>
@forelse($upcoming as $b) @include('booking._row', ['b' => $b])
@empty <p class="rounded-lg bg-white p-4 text-xs text-neutral-500">Belum ada jadwal. <a href="{{ route('booking.services') }}" class="font-semibold text-brand">Buat booking pertama</a></p>
@endforelse
@if($history->count())<h2 class="mb-2 mt-5 text-sm font-bold">Riwayat terakhir</h2>@foreach($history as $b) @include('booking._row', ['b' => $b]) @endforeach @endif
@endsection
EOF
cat > resources/views/booking/_row.blade.php <<'EOF'
<a href="{{ route('booking.show', $b) }}" class="card mb-2 flex items-center gap-3">
  <div class="w-11 rounded-lg bg-soft py-1 text-center text-brand"><span class="text-[10px]">{{ strtoupper($b->booking_date->translatedFormat('M')) }}</span><br><b>{{ $b->booking_date->day }}</b></div>
  <div><p class="text-sm font-bold">{{ $b->service->name }}</p><p class="text-[11px] text-neutral-500">{{ $b->booking_date->translatedFormat('l') }} · {{ $b->time_short }} WIB</p><span class="badge">{{ $b->status_label }}</span></div>
</a>
EOF
cat > resources/views/booking/show.blade.php <<'EOF'
@extends('layouts.app')
@section('content')
<a href="{{ route('booking.index') }}" class="text-xs text-brand">‹ Jadwal Bunda</a>
<h1 class="mb-4 mt-3 text-xl font-bold">Detail kunjungan</h1>
<div class="card space-y-2 text-sm">
  @foreach([['Layanan', $b->service->name], ['Tanggal', $b->booking_date->translatedFormat('l, j M Y')], ['Jam', $b->time_short . ' WIB'], ['Bidan', $b->practitioner->title . ' ' . $b->practitioner->name], ['Kode booking', $b->code], ['Status', $b->status_label]] as [$k, $v])
    <div class="flex justify-between"><span class="text-neutral-500">{{ $k }}</span><b>{{ $v }}</b></div>
  @endforeach
</div>
@if($b->can_change)
<form method="POST" action="{{ route('booking.cancel', $b) }}" class="mt-6 space-y-2" onsubmit="return confirm('Batalkan booking ini?')">@csrf
  <label class="text-xs">Alasan pembatalan</label>
  <select name="reason" class="input"><option>Ada keperluan mendadak</option><option>Sedang sakit</option><option>Ingin pindah ke klinik lain</option><option>Lainnya</option></select>
  <button class="w-full rounded-lg bg-red-600 py-3 text-sm font-semibold text-white">Batalkan booking</button>
  <p class="text-center text-[11px] text-neutral-500">Pembatalan paling lambat H-1.</p>
</form>
@endif
@endsection
EOF

echo "Selesai. Lanjut: php artisan migrate:fresh --seed && npm install && npm run dev"
