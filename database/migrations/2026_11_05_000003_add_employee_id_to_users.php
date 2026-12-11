<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** NIK Karyawan (nomor induk pegawai) untuk owner / petugas / bidan. NIK 16 digit tetap khusus pasien. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('employee_id', 30)->nullable()->after('nik_hash');
            $t->unique(['clinic_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['clinic_id', 'employee_id']);
            $t->dropColumn('employee_id');
        });
    }
};
