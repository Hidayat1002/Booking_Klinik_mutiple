<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Teks "Tentang klinik" yang tampil di portal tiap klinik (diisi Super Admin lewat Edit Klinik).
 * Kolom opsional: kosong = portal memakai kalimat bawaan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinics', function (Blueprint $table) {
            $table->text('about')->nullable()->after('address');
        });
    }

    public function down(): void
    {
        Schema::table('clinics', function (Blueprint $table) {
            $table->dropColumn('about');
        });
    }
};
