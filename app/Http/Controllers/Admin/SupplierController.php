<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BuyerProfile;
use App\Models\SupplierProfile;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = SupplierProfile::with('user')->latest()->get();

        return view('admin.suppliers.index', compact('suppliers'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,rejected,suspended',
        ]);

        $supplier = SupplierProfile::findOrFail($id);
        $supplier->status = $request->status;
        $supplier->save();

        return back()->with('success', 'Supplier status updated successfully.');
    }

    public function buyers()
    {
        $buyers = BuyerProfile::with('user')->latest()->get();

        // number of orders and amount spent per buyer account
        $orderStats = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('orders') && \Illuminate\Support\Facades\Schema::hasColumn('orders', 'user_id')) {
            $orderStats = \Illuminate\Support\Facades\DB::table('orders')
                ->whereIn('user_id', $buyers->pluck('user_id'))
                ->groupBy('user_id')
                ->selectRaw("user_id, COUNT(*) as orders_count, SUM(CASE WHEN status <> 'cancelled' THEN total ELSE 0 END) as orders_total, MAX(created_at) as last_order_at")
                ->get()
                ->keyBy('user_id');
        }

        return view('admin.buyers.index', compact('buyers', 'orderStats'));
    }
}
