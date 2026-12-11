<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sisi platform TemuBunda: paket langganan, klinik (tenant), dan riwayat pembayaran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->unsignedInteger('price')->default(0);            // harga per bulan (Rp)
            $t->unsignedSmallInteger('max_practitioners')->nullable(); // null = tanpa batas
            $t->boolean('whatsapp_enabled')->default(false);     // pengingat WhatsApp (Fonnte)
            $t->string('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('clinics', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();                         // temubunda.id/{slug}
            $t->string('city')->nullable();
            $t->string('address')->nullable();
            $t->string('leader')->nullable();                     // cadangan nama pimpinan di cetakan
            $t->string('phone')->nullable();
            $t->string('open_time', 5)->default('08:00');
            $t->string('close_time', 5)->default('21:00');
            $t->foreignId('plan_id')->nullable()->constrained('plans');
            $t->string('status')->default('active');              // trial | active | suspended
            $t->date('expires_at')->nullable();                   // null = tanpa batas (mis. klinik pilot)
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->string('invoice_no')->unique();
            $t->foreignId('clinic_id')->constrained('clinics');
            $t->foreignId('plan_id')->constrained('plans');
            $t->unsignedTinyInteger('months')->default(1);
            $t->unsignedBigInteger('amount')->default(0);
            $t->date('period_start');
            $t->date('period_end');
            $t->string('status')->default('paid');               // paid | pending | cancelled
            $t->timestamp('paid_at')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index(['status', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('clinics');
        Schema::dropIfExists('plans');
    }
};
