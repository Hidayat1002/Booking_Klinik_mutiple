<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            // NIK disimpan TERENKRIPSI (cast 'encrypted' di model). Karena hasil enkripsi selalu berbeda,
            // keunikan & pencarian memakai nik_hash (HMAC-SHA256) — NIK asli tidak pernah di-query langsung.
            $t->text('nik')->nullable()->after('phone');
            $t->string('nik_hash', 64)->nullable()->unique()->after('nik');
            $t->date('birth_date')->nullable()->after('nik_hash');
            $t->text('address')->nullable()->after('birth_date');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['nik_hash']);
            $t->dropColumn(['nik', 'nik_hash', 'birth_date', 'address']);
        });
    }
};
