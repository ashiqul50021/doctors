<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * true = the password is still the user's mobile number (account was created automatically
     * at booking/checkout, or an admin reset it). It turns false as soon as the user picks a password.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'password_is_default')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('password_is_default')->default(false)->after('password');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'password_is_default')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('password_is_default');
            });
        }
    }
};
