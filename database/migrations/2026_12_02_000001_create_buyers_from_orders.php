<?php

use App\Support\AutoAccount;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Everyone who ever ordered appears in admin > Buyers List:
 * each order without a buyer account gets the buyer with the same mobile number/email,
 * or a new buyer account (name/phone/address from the order, password 12345678).
 * Patient accounts are not changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('orders') || !Schema::hasColumn('orders', 'user_id') || !Schema::hasTable('buyer_profiles')) {
            return;
        }

        $buyerIds = DB::table('users')->where('role', 'buyer')->pluck('id')->flip();

        DB::table('orders')->orderBy('id')->get()->each(function ($order) use (&$buyerIds) {
            if ($order->user_id && isset($buyerIds[$order->user_id])) {
                return; // already a buyer's order
            }

            $phone = $order->customer_phone ?: ($order->shipping_phone ?? null);
            $address = trim(implode(', ', array_filter([$order->shipping_address ?? null, $order->shipping_city ?? null])), ', ') ?: null;

            [$buyer] = AutoAccount::buyerForOrder($order->customer_name, $phone, $order->customer_email, $address);
            if ($buyer) {
                DB::table('orders')->where('id', $order->id)->update(['user_id' => $buyer->id]);
                $buyerIds[$buyer->id] = true;
            }
        });
    }

    public function down(): void
    {
        // Buyer accounts are kept.
    }
};
