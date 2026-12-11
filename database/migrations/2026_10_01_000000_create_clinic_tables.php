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
