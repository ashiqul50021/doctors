<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            // Every gateway session started for this enrollment: {"CRS-12-AB12CD34": "960.00", ...}.
            // A student may pay in an older tab, so any of these attempts can settle the enrollment.
            $table->json('payment_attempts')->nullable()->after('payment_tran_id');
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn('payment_attempts');
        });
    }
};
