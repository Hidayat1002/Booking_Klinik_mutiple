<?php

use App\Http\Controllers\{ImpersonationController, PlatformUserController, AdminController, AuthController, BidanController, BookingController, ClinicScheduleController, HomeController, PlatformController, PractitionerScheduleController, ReminderController, ReportController, ServiceController, UserManagementController};
use App\Http\Middleware\EnsureProfileComplete;
use Illuminate\Support\Facades\Route;

Route::pattern('clinic', '[a-z0-9][a-z0-9-]*');

// =====================================================================
// PLATFORM TEMUBUNDA (pemilik platform): kelola klinik, paket, pembayaran
// =====================================================================
Route::get('/', [PlatformController::class, 'landing'])->name('platform.landing');

// Callback Google harus satu alamat tetap; klinik asal disimpan di sesi saat redirect
Route::get('/auth/google/callback', [AuthController::class, 'googleCallback'])->name('google.callback');

Route::prefix('platform')->name('platform.')->group(function () {
    // Tanpa middleware 'guest' (lihat PlatformController::loginForm): mencegah loop redirect
    Route::get('/masuk', [PlatformController::class, 'loginForm'])->name('login');
    Route::post('/masuk', [PlatformController::class, 'login'])->middleware('throttle:5,1');

    // Di luar middleware 'superadmin': saat dipanggil, yang sedang login adalah akun klinik
    Route::post('/kembali', [ImpersonationController::class, 'stop'])->name('impersonate.stop');

    Route::middleware('superadmin')->group(function () {
        // Kelola akun (admin, petugas/bidan, pasien) per klinik
        Route::prefix('klinik/{kid}/akun')->whereNumber('kid')->middleware('platform.clinic')->name('users.')->group(function () {
            Route::get('/', [PlatformUserController::class, 'index'])->name('index');
            Route::get('/tambah', [PlatformUserController::class, 'create'])->name('create');
            Route::post('/', [PlatformUserController::class, 'store'])->name('store');
            Route::get('/{user}/edit', [PlatformUserController::class, 'edit'])->name('edit');
            Route::put('/{user}', [PlatformUserController::class, 'update'])->name('update');
            Route::delete('/{user}', [PlatformUserController::class, 'destroy'])->name('destroy');
            Route::post('/{uid}/pulihkan', [PlatformUserController::class, 'restore'])->whereNumber('uid')->name('restore');
            Route::post('/{user}/blacklist', [PlatformUserController::class, 'blacklist'])->name('blacklist');
            Route::post('/{user}/buka-blacklist', [PlatformUserController::class, 'unblacklist'])->name('unblacklist');
        });
        Route::post('/keluar', [PlatformController::class, 'logout'])->name('logout');
        Route::get('/', [PlatformController::class, 'dashboard'])->name('dashboard');

        Route::get('/klinik', [PlatformController::class, 'clinics'])->name('clinics');
        Route::get('/klinik/{id}/buka', [PlatformController::class, 'openClinic'])->whereNumber('id')->name('clinics.open');
        Route::get('/klinik/tambah', [PlatformController::class, 'clinicCreate'])->name('clinics.create');
        Route::post('/klinik', [PlatformController::class, 'clinicStore'])->name('clinics.store');
        Route::get('/klinik/{id}/edit', [PlatformController::class, 'clinicEdit'])->name('clinics.edit');
        Route::put('/klinik/{id}', [PlatformController::class, 'clinicUpdate'])->name('clinics.update');
        Route::post('/klinik/{id}/tangguhkan', [PlatformController::class, 'clinicToggle'])->name('clinics.toggle');

        Route::get('/paket', [PlatformController::class, 'plans'])->name('plans');
        Route::put('/paket/{id}', [PlatformController::class, 'planUpdate'])->name('plans.update');

        Route::get('/log', [PlatformController::class, 'logs'])->name('logs');
        Route::get('/pembayaran', [PlatformController::class, 'payments'])->name('payments');
        Route::post('/pembayaran', [PlatformController::class, 'paymentStore'])->name('payments.store');
    });
});

// =====================================================================
// APLIKASI KLINIK: temubunda.id/{slug-klinik}/...  (semua route lama)
// =====================================================================
Route::prefix('{clinic}')->group(function () {



// Halaman awal: tamu melihat landing (logo + poster), akun masuk diarahkan sesuai peran
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/portal', [HomeController::class, 'portal'])->name('portal');

Route::middleware('guest')->group(function () {
    Route::get('/daftar', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register']);
    Route::get('/masuk', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login']);
    Route::get('/auth/google', [AuthController::class, 'googleRedirect'])->name('google.redirect');
});

Route::middleware(['auth', EnsureProfileComplete::class])->group(function () {
    Route::get('/lengkapi-data', [AuthController::class, 'profileForm'])->name('profile.form');
    Route::post('/lengkapi-data', [AuthController::class, 'profileSave'])->name('profile.save');
    Route::get('/jadwal-bidan', [PractitionerScheduleController::class, 'index'])->name('schedule.practitioners');
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
});

// ===== PASIEN =====
Route::middleware(['auth', EnsureProfileComplete::class, 'role:patient'])->group(function () {
    // Membuat booking baru: ditutup untuk pasien yang di-blacklist
    Route::middleware('not.blacklisted')->group(function () {
        Route::get('/booking', [BookingController::class, 'services'])->name('booking.services');
        Route::get('/booking/layanan/{service}', [BookingController::class, 'pickSlot'])->name('booking.slots');
        Route::get('/booking/konfirmasi', [BookingController::class, 'confirm'])->name('booking.confirm');
        Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
    });
    Route::get('/booking/{booking}/selesai', [BookingController::class, 'done'])->name('booking.done');
    Route::get('/jadwal', [BookingController::class, 'index'])->name('booking.index');
    Route::get('/jadwal/{booking}', [BookingController::class, 'show'])->name('booking.show');
    Route::get('/jadwal/{booking}/batal', [BookingController::class, 'cancelForm'])->name('booking.cancel.form');
    Route::post('/jadwal/{booking}/batal', [BookingController::class, 'cancel'])->name('booking.cancel');
});

$userCrud = function () {
    Route::get('/', [UserManagementController::class, 'index'])->name('index');
    Route::get('/tambah', [UserManagementController::class, 'create'])->name('create');
    Route::post('/', [UserManagementController::class, 'store'])->name('store');
    Route::get('/{user}/edit', [UserManagementController::class, 'edit'])->name('edit');
    Route::put('/{user}', [UserManagementController::class, 'update'])->name('update');
    Route::delete('/{user}', [UserManagementController::class, 'destroy'])->name('destroy');
    Route::post('/{id}/pulihkan', [UserManagementController::class, 'restore'])->name('restore');
};

// ===== BIDAN =====
Route::middleware(['auth', EnsureProfileComplete::class, 'role:midwife'])->group(function () {
    Route::get('/bidan', [BidanController::class, 'dashboard'])->name('bidan.dashboard');
});

// ===== OWNER, PETUGAS, BIDAN: daftar booking + proses booking =====
// Bidan hanya boleh memproses booking miliknya sendiri (dicek di AdminController::authorizeBooking)
Route::middleware(['auth', EnsureProfileComplete::class, 'role:owner,staff,midwife'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('/booking', [AdminController::class, 'bookings'])->name('bookings');
        Route::post('/booking/{booking}/konfirmasi', [AdminController::class, 'confirm'])->name('bookings.confirm');
        Route::post('/booking/{booking}/tolak', [AdminController::class, 'reject'])->name('bookings.reject');
        Route::post('/booking/{booking}/proses/{to}', [AdminController::class, 'progress'])->name('bookings.progress');
    });

// ===== OWNER & PETUGAS =====
Route::middleware(['auth', EnsureProfileComplete::class, 'role:owner,staff'])
    ->prefix('admin')->name('admin.')->group(function () use ($userCrud) {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

        // Kirim otomatis via Fonnte
        Route::post('/booking/{booking}/kirim-notif/{tipe}', [AdminController::class, 'kirimNotifManual'])->name('bookings.kirim_notif');

        Route::get('/booking/{booking}/edit', [AdminController::class, 'edit'])->name('bookings.edit');
        Route::put('/booking/{booking}', [AdminController::class, 'update'])->name('bookings.update');
        Route::delete('/booking/{booking}', [AdminController::class, 'destroy'])->name('bookings.destroy');

        Route::get('/laporan', [ReportController::class, 'index'])->name('reports');
        Route::get('/laporan/rekap', [ReportController::class, 'rekap'])->name('reports.rekap');
        Route::get('/laporan/unduh', [ReportController::class, 'export'])->name('reports.export');

        Route::prefix('layanan')->name('services.')->group(function () {
            Route::get('/', [ServiceController::class, 'index'])->name('index');
            Route::get('/tambah', [ServiceController::class, 'create'])->name('create');
            Route::post('/', [ServiceController::class, 'store'])->name('store');
            Route::get('/{service}/edit', [ServiceController::class, 'edit'])->name('edit');
            Route::put('/{service}', [ServiceController::class, 'update'])->name('update');
            Route::post('/{service}/aktif', [ServiceController::class, 'toggle'])->name('toggle');
            Route::delete('/{service}', [ServiceController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/pulihkan', [ServiceController::class, 'restore'])->name('restore');
        });

        // Pengelolaan Jadwal Pelayanan: jam praktik bidan, libur klinik, pengumuman
        Route::prefix('jadwal-pelayanan')->name('clinic.')->group(function () {
            Route::get('/', [ClinicScheduleController::class, 'index'])->name('index');
            Route::post('/praktik', [ClinicScheduleController::class, 'storeSchedule'])->name('schedule.store');
            Route::get('/praktik/{schedule}/edit', [ClinicScheduleController::class, 'editSchedule'])->name('schedule.edit');
            Route::put('/praktik/{schedule}', [ClinicScheduleController::class, 'updateSchedule'])->name('schedule.update');
            Route::delete('/praktik/{schedule}', [ClinicScheduleController::class, 'destroySchedule'])->name('schedule.destroy');
            Route::post('/libur', [ClinicScheduleController::class, 'storeClosure'])->name('closure.store');
            Route::delete('/libur/{closure}', [ClinicScheduleController::class, 'destroyClosure'])->name('closure.destroy');
            Route::post('/pengumuman', [ClinicScheduleController::class, 'storeAnnouncement'])->name('announcement.store');
            Route::post('/pengumuman/{announcement}/tayang', [ClinicScheduleController::class, 'toggleAnnouncement'])->name('announcement.toggle');
            Route::delete('/pengumuman/{announcement}', [ClinicScheduleController::class, 'destroyAnnouncement'])->name('announcement.destroy');
        });

        Route::prefix('pengingat')->name('reminders.')->group(function () {
            Route::get('/', [ReminderController::class, 'index'])->name('index');
            Route::get('/tambah', [ReminderController::class, 'create'])->name('create');
            Route::post('/', [ReminderController::class, 'store'])->name('store');
            Route::get('/{rule}/edit', [ReminderController::class, 'edit'])->name('edit');
            Route::put('/{rule}', [ReminderController::class, 'update'])->name('update');
            Route::post('/{rule}/aktif', [ReminderController::class, 'toggle'])->name('toggle');
            Route::delete('/{rule}', [ReminderController::class, 'destroy'])->name('destroy');
        });

        // Menu Pasien (owner & petugas), termasuk blacklist / buka blacklist
        Route::prefix('pasien')->name('patients.')->group(function () use ($userCrud) {
            $userCrud();
            Route::post('/{user}/blacklist', [UserManagementController::class, 'blacklist'])->name('blacklist');
            Route::post('/{user}/buka-blacklist', [UserManagementController::class, 'unblacklist'])->name('unblacklist');
        });

        // Menu Petugas (owner, petugas, bidan) + Hak Akses: HANYA owner
        Route::middleware('role:owner')->prefix('petugas')->name('users.')->group(function () use ($userCrud) {
            Route::get('/hak-akses', [UserManagementController::class, 'permissions'])->name('permissions');
            $userCrud();
        });
    });
});
