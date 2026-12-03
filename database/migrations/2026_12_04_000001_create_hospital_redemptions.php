<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hospital discount redemptions + commission ledger. Safe to run again.
     *  - partner_hospitals : commission_percent (our share of the bill), user_id (hospital login)
     *  - agents            : health_card_commission_rate (% of OUR commission paid to the agent)
     *  - health_cards      : agent_id (who referred the card holder)
     */
    public function up(): void
    {
        if (Schema::hasTable('partner_hospitals')) {
            Schema::table('partner_hospitals', function (Blueprint $table) {
                if (!Schema::hasColumn('partner_hospitals', 'commission_percent')) {
                    $table->decimal('commission_percent', 5, 2)->nullable();
                }
                if (!Schema::hasColumn('partner_hospitals', 'user_id')) {
                    $table->unsignedBigInteger('user_id')->nullable()->index();
                }
            });
        }

        if (Schema::hasTable('agents') && !Schema::hasColumn('agents', 'health_card_commission_rate')) {
            Schema::table('agents', function (Blueprint $table) {
                $table->decimal('health_card_commission_rate', 5, 2)->default(20);
            });
        }

        // agent_transactions.type was an ENUM of the old commission kinds: make it a plain string so
        // 'commission_health_card' can be stored (existing values are kept as they are).
        if (Schema::hasTable('agent_transactions') && DB::getDriverName() === 'mysql') {
            $col = collect(Schema::getColumns('agent_transactions'))->firstWhere('name', 'type');
            if ($col && str_starts_with(strtolower((string) ($col['type'] ?? '')), 'enum')) {
                DB::statement('ALTER TABLE agent_transactions MODIFY type VARCHAR(50) NOT NULL');
            }
        }

        if (Schema::hasTable('health_cards') && !Schema::hasColumn('health_cards', 'agent_id')) {
            Schema::table('health_cards', function (Blueprint $table) {
                $table->unsignedBigInteger('agent_id')->nullable()->index();
            });
        }

        if (!Schema::hasTable('hospital_redemptions')) {
            Schema::create('hospital_redemptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('partner_hospital_id')->index();
                $table->unsignedBigInteger('health_card_id')->nullable()->index();
                $table->unsignedBigInteger('patient_id')->index();
                $table->unsignedBigInteger('agent_id')->nullable()->index();
                $table->unsignedBigInteger('entered_by')->nullable();      // hospital user
                $table->string('service')->nullable();
                $table->date('visit_date');
                $table->decimal('bill_amount', 12, 2);
                // Rates are copied here so later changes never rewrite old records.
                $table->decimal('discount_percent', 5, 2)->default(0);
                $table->decimal('commission_percent', 5, 2)->default(0);
                $table->decimal('agent_rate', 5, 2)->default(0);           // % of our commission
                $table->decimal('discount_amount', 12, 2)->default(0);
                $table->decimal('patient_pays', 12, 2)->default(0);
                $table->decimal('commission_amount', 12, 2)->default(0);   // hospital owes us
                $table->decimal('agent_amount', 12, 2)->default(0);        // part of it goes to the agent
                $table->string('status', 20)->default('pending');          // pending | verified | disputed | cancelled
                $table->timestamp('verified_at')->nullable();
                $table->string('dispute_reason')->nullable();
                $table->timestamp('received_at')->nullable();              // hospital paid us the commission
                $table->unsignedBigInteger('received_by')->nullable();
                $table->timestamp('agent_credited_at')->nullable();
                $table->timestamps();
                $table->index(['partner_hospital_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hospital_redemptions');
    }
};
