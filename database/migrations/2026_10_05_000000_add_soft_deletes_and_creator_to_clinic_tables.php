<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tabel yang mendapat flag hapus (deleted_at). `bookings` sudah punya dari migration sebelumnya.
    private array $flagged = ['users', 'practitioners', 'services', 'schedules', 'clinic_closures', 'announcements'];

    public function up(): void
    {
        foreach ($this->flagged as $table) {
            Schema::table($table, fn(Blueprint $t) => $t->softDeletes());
        }

        // Siapa yang membuat data
        Schema::table('clinic_closures', function (Blueprint $t) {
            $t->foreignId('user_id')->nullable()->after('reason')->constrained()->nullOnDelete();
        });
        Schema::table('announcements', function (Blueprint $t) {
            $t->foreignId('user_id')->nullable()->after('published_at')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('announcements', fn(Blueprint $t) => $t->dropConstrainedForeignId('user_id'));
        Schema::table('clinic_closures', fn(Blueprint $t) => $t->dropConstrainedForeignId('user_id'));

        foreach ($this->flagged as $table) {
            Schema::table($table, fn(Blueprint $t) => $t->dropSoftDeletes());
        }
    }
};
