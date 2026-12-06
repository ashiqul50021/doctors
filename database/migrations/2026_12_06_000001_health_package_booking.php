<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Health package tests/discount/doctor fee, hospital district/area, package bookings. Safe to run again. */
    public function up(): void
    {
        if (Schema::hasTable('health_packages')) {
            Schema::table('health_packages', function (Blueprint $table) {
                if (!Schema::hasColumn('health_packages', 'tests')) {
                    $table->json('tests')->nullable();
                }
                if (!Schema::hasColumn('health_packages', 'discount_percent')) {
                    $table->decimal('discount_percent', 5, 2)->default(25);
                }
                if (!Schema::hasColumn('health_packages', 'coupon_discount')) {
                    $table->decimal('coupon_discount', 10, 2)->default(0);   // fixed ৳ off when an agent coupon is used
                }
                if (!Schema::hasColumn('health_packages', 'doctor_fee')) {
                    $table->decimal('doctor_fee', 10, 2)->default(1000);
                }
            });
        }

        if (Schema::hasTable('partner_hospitals')) {
            Schema::table('partner_hospitals', function (Blueprint $table) {
                if (!Schema::hasColumn('partner_hospitals', 'district')) {
                    $table->string('district', 100)->nullable()->index();
                }
                if (!Schema::hasColumn('partner_hospitals', 'area')) {
                    $table->string('area', 100)->nullable();
                }
            });
        }

        if (Schema::hasTable('agents') && !Schema::hasColumn('agents', 'package_commission_rate')) {
            Schema::table('agents', function (Blueprint $table) {
                $table->decimal('package_commission_rate', 5, 2)->default(20);   // % of OUR commission
            });
        }

        if (Schema::hasTable('package_bookings') && !Schema::hasColumn('package_bookings', 'token')) {
            Schema::table('package_bookings', function (Blueprint $table) {
                $table->string('token', 40)->nullable()->unique();      // secret link to the invoice (no login needed)
                $table->string('contact_name')->nullable();
                $table->string('contact_phone', 30)->nullable();
                $table->string('contact_email')->nullable();
            });
        }

        if (Schema::hasTable('package_bookings') && !Schema::hasColumn('package_bookings', 'coupon_code')) {
            Schema::table('package_bookings', function (Blueprint $table) {
                $table->string('coupon_code', 50)->nullable();
                $table->decimal('coupon_discount', 12, 2)->default(0);
                $table->json('doctors')->nullable();
            });
        }

        // Which hospitals serve which package, with the package's own commission % and doctor names.
        if (!Schema::hasTable('health_package_hospitals')) {
            Schema::create('health_package_hospitals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('health_package_id')->index();
                $table->unsignedBigInteger('partner_hospital_id')->index();
                $table->decimal('commission_percent', 5, 2)->nullable();
                $table->json('doctors')->nullable();          // ["Major Dr Mohammad Bayazid", ...]
                $table->timestamps();
                $table->unique(['health_package_id', 'partner_hospital_id'], 'hph_unique');
            });
        }

        if (!Schema::hasTable('hospital_doctors')) {
            Schema::create('hospital_doctors', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('partner_hospital_id')->index();
                $table->string('name');
                $table->string('degree')->nullable();
                $table->string('speciality')->nullable();
                $table->json('package_ids')->nullable();   // empty = every package
                $table->timestamps();
            });
        }

        if (Schema::hasTable('package_bookings') && !Schema::hasColumn('package_bookings', 'agent_id')) {
            Schema::table('package_bookings', function (Blueprint $table) {
                $table->unsignedBigInteger('agent_id')->nullable()->index();
            });
        }

        if (!Schema::hasTable('package_bookings')) {
            Schema::create('package_bookings', function (Blueprint $table) {
                $table->id();
                $table->string('invoice_no', 30)->unique();
                $table->unsignedBigInteger('health_package_id')->nullable()->index();
                $table->unsignedBigInteger('partner_hospital_id')->index();
                $table->unsignedBigInteger('patient_id')->index();
                $table->string('package_title');
                $table->json('tests');                              // snapshot: [{name, price}]
                $table->decimal('subtotal', 12, 2);
                $table->decimal('discount_percent', 5, 2)->default(0);
                $table->decimal('discount_amount', 12, 2)->default(0);
                $table->decimal('doctor_fee', 12, 2)->default(0);
                $table->decimal('total_payable', 12, 2);
                $table->unsignedBigInteger('agent_id')->nullable()->index();       // who brought the patient
                $table->unsignedBigInteger('redemption_id')->nullable()->index();  // set when the hospital bills it
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('package_bookings');
    }
};
