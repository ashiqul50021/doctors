<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Requests from users to delete their account (required by Google Play / App Store for apps
 * with sign-up). Admins review and process them; medical and payment records may need to be
 * kept for legal reasons, so deletion is not automatic.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_deletion_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Kept so the request stays readable after the account itself is deleted.
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('role', 30)->nullable();
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending'); // pending | completed | rejected
            $table->text('admin_note')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_deletion_requests');
    }
};
