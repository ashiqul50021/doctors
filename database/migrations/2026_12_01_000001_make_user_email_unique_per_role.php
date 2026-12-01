<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * One person can be a patient, doctor, agent, buyer, seller and supplier with the same
     * email/number: each role is its own account, so the email only has to be unique per role.
     */
    public function up(): void
    {
        $indexes = collect(Schema::getIndexes('users'))->pluck('name');

        Schema::table('users', function (Blueprint $table) use ($indexes) {
            if ($indexes->contains('users_email_unique')) {
                $table->dropUnique('users_email_unique');
            }
            if (!$indexes->contains('users_email_role_unique')) {
                $table->unique(['email', 'role'], 'users_email_role_unique');
            }
        });
    }

    public function down(): void
    {
        $indexes = collect(Schema::getIndexes('users'))->pluck('name');

        Schema::table('users', function (Blueprint $table) use ($indexes) {
            if ($indexes->contains('users_email_role_unique')) {
                $table->dropUnique('users_email_role_unique');
            }
            if (!$indexes->contains('users_email_unique')) {
                $table->unique('email'); // fails if the same email is now used by several roles
            }
        });
    }
};
