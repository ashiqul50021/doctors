<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * The Health Card feature needs new patient columns and three new tables. On a server where
 * `php artisan migrate` has not been run yet (or cannot be run), create them on first use
 * instead of crashing. The migration files are written to be safe to run again afterwards.
 */
class HealthCardSchema
{
    private const MIGRATIONS = [
        '2026_12_03_000001_add_medical_info_to_patients_table',
        '2026_12_03_000002_create_health_cards_tables',
        '2026_12_04_000001_create_hospital_redemptions',
        '2026_12_06_000001_health_package_booking',
    ];

    private static ?bool $ready = null;

    public static function ready(): bool
    {
        if (static::$ready === null) {
            try {
                static::$ready = Schema::hasTable('health_cards')
                    && Schema::hasTable('health_card_logs')
                    && Schema::hasTable('partner_hospitals')
                    && Schema::hasColumn('patients', 'allergies')
                    && Schema::hasColumn('patients', 'emergency_scan_enabled')
                    && Schema::hasTable('hospital_redemptions')
                    && Schema::hasColumn('partner_hospitals', 'commission_percent')
                    && Schema::hasColumn('health_cards', 'agent_id')
                    && Schema::hasColumn('agents', 'health_card_commission_rate')
                    && Schema::hasTable('package_bookings')
                    && Schema::hasColumn('health_packages', 'doctor_fee')
                    && Schema::hasColumn('partner_hospitals', 'district')
                    && Schema::hasColumn('package_bookings', 'agent_id')
                    && Schema::hasColumn('agents', 'package_commission_rate')
                    && Schema::hasColumn('package_bookings', 'coupon_code')
                    && Schema::hasColumn('health_packages', 'coupon_discount')
                    && Schema::hasTable('hospital_doctors')
                    && Schema::hasTable('health_package_hospitals')
                    && Schema::hasColumn('package_bookings', 'token');
            } catch (\Throwable $e) {
                static::$ready = false;
            }
        }

        return static::$ready;
    }

    /**
     * Same idea for the "email unique per role" index: if the server still has the old
     * unique(email), a patient and a buyer sharing one email collide on profile save.
     */
    public static function ensureRoleEmailIndex(): void
    {
        try {
            $names = collect(Schema::getIndexes('users'))->pluck('name');
            if (!$names->contains('users_email_unique') && $names->contains('users_email_role_unique')) {
                return;
            }
            $migration = require database_path('migrations/2026_12_01_000001_make_user_email_unique_per_role.php');
            $migration->up();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Create whatever is missing. Never throws. */
    public static function ensure(): void
    {
        if (static::ready()) {
            return;
        }

        try {
            foreach (self::MIGRATIONS as $name) {
                $migration = require database_path("migrations/{$name}.php");
                $migration->up();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        static::$ready = null; // look again
    }
}
