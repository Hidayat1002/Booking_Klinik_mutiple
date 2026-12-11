<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Akun bidan terhubung ke data bidan (jadwal & booking) lewat practitioner_id
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('practitioner_id')->nullable()->after('role')
                ->constrained('practitioners')->nullOnDelete();
        });

        // Harga disimpan di booking (snapshot) supaya rekap bulan lalu tidak berubah
        // kalau harga layanan dinaikkan.
        Schema::table('bookings', function (Blueprint $t) {
            $t->unsignedInteger('price')->default(0)->after('booking_time');
        });
        DB::statement('UPDATE bookings SET price = COALESCE((SELECT price FROM services WHERE services.id = bookings.service_id), 0)');

        // Peran lama "admin" (Bidan Kepala) sekarang bernama "owner"
        DB::table('users')->where('role', 'admin')->update(['role' => 'owner']);
    }

    public function down(): void
    {
        DB::table('users')->whereIn('role', ['owner'])->update(['role' => 'admin']);
        DB::table('users')->where('role', 'midwife')->update(['role' => 'staff']);

        Schema::table('bookings', fn(Blueprint $t) => $t->dropColumn('price'));
        Schema::table('users', fn(Blueprint $t) => $t->dropConstrainedForeignId('practitioner_id'));
    }
};
