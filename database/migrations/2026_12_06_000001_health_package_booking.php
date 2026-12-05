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
