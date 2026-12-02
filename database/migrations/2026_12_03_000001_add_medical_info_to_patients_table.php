<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $columns = [
                'allergies' => fn () => $table->text('allergies')->nullable(),
                'chronic_diseases' => fn () => $table->json('chronic_diseases')->nullable(),
                'chronic_diseases_other' => fn () => $table->text('chronic_diseases_other')->nullable(),
                'current_medications' => fn () => $table->text('current_medications')->nullable(),
                'implanted_devices' => fn () => $table->json('implanted_devices')->nullable(),
                'implanted_devices_other' => fn () => $table->text('implanted_devices_other')->nullable(),
                'past_surgeries' => fn () => $table->text('past_surgeries')->nullable(),
                'anticoagulant_use' => fn () => $table->boolean('anticoagulant_use')->default(false),
                'anticoagulant_details' => fn () => $table->text('anticoagulant_details')->nullable(),
                'vaccinations' => fn () => $table->text('vaccinations')->nullable(),
                'emergency_contact_name' => fn () => $table->string('emergency_contact_name')->nullable(),
                'emergency_contact_relation' => fn () => $table->string('emergency_contact_relation')->nullable(),
                'emergency_contact_phone' => fn () => $table->string('emergency_contact_phone', 30)->nullable(),
                'emergency_scan_enabled' => fn () => $table->boolean('emergency_scan_enabled')->default(true),
            ];
            foreach ($columns as $name => $add) {
                if (!Schema::hasColumn('patients', $name)) {
                    $add();
                }
            }
        });
    }

    public function down(): void
    {
        $drop = array_values(array_filter([
            'allergies', 'chronic_diseases', 'chronic_diseases_other', 'current_medications', 'implanted_devices',
            'implanted_devices_other', 'past_surgeries', 'anticoagulant_use', 'anticoagulant_details', 'vaccinations',
            'emergency_contact_name', 'emergency_contact_relation', 'emergency_contact_phone', 'emergency_scan_enabled',
        ], fn ($c) => Schema::hasColumn('patients', $c)));

        if ($drop) {
            Schema::table('patients', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }
    }
};
