<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_blacklisted')->default(false)->after('practitioner_id');
            $t->timestamp('blacklisted_at')->nullable()->after('is_blacklisted');
            $t->string('blacklist_reason', 150)->nullable()->after('blacklisted_at');
            $t->foreignId('blacklisted_by')->nullable()->after('blacklist_reason')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('blacklisted_by');
            $t->dropColumn(['is_blacklisted', 'blacklisted_at', 'blacklist_reason']);
        });
    }
};
