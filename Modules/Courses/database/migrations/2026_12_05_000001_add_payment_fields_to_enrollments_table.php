<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            // 'pending' = waiting for payment; access is granted only for active/completed.
            $table->enum('status', ['pending', 'active', 'completed', 'cancelled'])->default('active')->change();

            $table->decimal('amount', 10, 2)->default(0)->after('progress');
            // free | pending | paid | failed | cancelled (null for rows created before payments existed)
            $table->string('payment_status')->nullable()->after('amount');
            $table->string('payment_tran_id')->nullable()->unique()->after('payment_status');
            $table->string('transaction_id')->nullable()->after('payment_tran_id');
            $table->timestamp('paid_at')->nullable()->after('transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropUnique(['payment_tran_id']);
            $table->dropColumn(['amount', 'payment_status', 'payment_tran_id', 'transaction_id', 'paid_at']);
        });

        \Illuminate\Support\Facades\DB::table('enrollments')->where('status', 'pending')->update(['status' => 'cancelled']);

        Schema::table('enrollments', function (Blueprint $table) {
            $table->enum('status', ['active', 'completed', 'cancelled'])->default('active')->change();
        });
    }
};
