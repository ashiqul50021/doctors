<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('health_cards')) Schema::create('health_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('card_number', 30)->unique();
            $table->string('token', 64)->unique();            // random secret used in the QR link
            $table->string('status', 20)->default('pending'); // pending | approved | rejected | revoked
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('rejected_reason')->nullable();
            $table->timestamps();
        });

        if (!Schema::hasTable('health_card_logs')) Schema::create('health_card_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('health_card_id')->nullable();
            $table->unsignedBigInteger('viewer_user_id')->nullable();
            $table->string('viewer_role', 20)->nullable();
            $table->string('type', 30); // doctor_scan | doctor_profile | emergency | public
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['patient_id', 'created_at']);
        });

        if (!Schema::hasTable('partner_hospitals')) Schema::create('partner_hospitals', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->decimal('discount_percent', 5, 2)->nullable();
            $table->text('discount_details')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_hospitals');
        Schema::dropIfExists('health_card_logs');
        Schema::dropIfExists('health_cards');
    }
};
