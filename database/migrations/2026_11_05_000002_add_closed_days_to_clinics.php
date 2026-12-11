<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Hari libur mingguan klinik (nomor hari ISO: 1=Senin ... 7=Minggu, dipisah koma, mis. "7"). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinics', fn(Blueprint $t) => $t->string('closed_days', 20)->nullable()->after('close_time'));
    }

    public function down(): void
    {
        Schema::table('clinics', fn(Blueprint $t) => $t->dropColumn('closed_days'));
    }
};
