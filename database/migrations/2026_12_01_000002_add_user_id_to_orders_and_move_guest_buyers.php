<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Shop purchases belong to Buyer accounts (admin > Buyers List), not to patients.
 *  1. orders.user_id: the buyer account that placed the order.
 *  2. Existing auto-created "patients" that only ever bought products (no appointment,
 *     no prescription) are moved to Buyer accounts.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }

        if (!Schema::hasColumn('orders', 'user_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->after('patient_id')->index();
            });
        }

        // Orders already linked to a patient: remember that patient's user.
        DB::table('orders')->whereNull('user_id')->whereNotNull('patient_id')->orderBy('id')->each(function ($order) {
            $userId = DB::table('patients')->where('id', $order->patient_id)->value('user_id');
            if ($userId) {
                DB::table('orders')->where('id', $order->id)->update(['user_id' => $userId]);
            }
        });

        if (!Schema::hasTable('buyer_profiles')) {
            return;
        }

        $hasDefaultFlag = Schema::hasColumn('users', 'password_is_default');
        $patients = DB::table('patients')
            ->join('users', 'users.id', '=', 'patients.user_id')
            ->where('users.role', 'patient')
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('orders')->whereColumn('orders.patient_id', 'patients.id'))
            // nothing else uses the patient profile (it is deleted below)
            ->where(function ($q) {
                foreach (['appointments', 'prescriptions', 'favourites', 'reviews', 'product_reviews'] as $table) {
                    if (Schema::hasTable($table) && Schema::hasColumn($table, 'patient_id')) {
                        $q->whereNotExists(fn ($s) => $s->select(DB::raw(1))->from($table)->whereColumn($table . '.patient_id', 'patients.id'));
                    }
                }
            })
            // only accounts made automatically at checkout
            ->where(function ($q) use ($hasDefaultFlag) {
                $q->where('users.email', 'like', 'guest\_%');
                if ($hasDefaultFlag) {
                    $q->orWhere('users.password_is_default', true);
                }
            })
            ->select('patients.id as patient_id', 'patients.phone', 'patients.address', 'users.id as user_id', 'users.email')
            ->get();

        foreach ($patients as $p) {
            // a buyer account with this email already exists -> leave it alone
            if (DB::table('users')->where('email', $p->email)->where('role', 'buyer')->exists()) {
                continue;
            }

            DB::transaction(function () use ($p) {
                DB::table('orders')->where('patient_id', $p->patient_id)->update(['patient_id' => null, 'user_id' => $p->user_id]);
                DB::table('users')->where('id', $p->user_id)->update(['role' => 'buyer']);
                if (!DB::table('buyer_profiles')->where('user_id', $p->user_id)->exists()) {
                    DB::table('buyer_profiles')->insert([
                        'user_id' => $p->user_id,
                        'phone' => $p->phone,
                        'address' => $p->address,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                DB::table('patients')->where('id', $p->patient_id)->delete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'user_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropIndex(['user_id']);
                $table->dropColumn('user_id');
            });
        }
    }
};
