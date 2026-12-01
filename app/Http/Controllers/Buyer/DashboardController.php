<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/** Buyer area: order history and password change. */
class DashboardController extends Controller
{
    public function orders()
    {
        $user = Auth::user();
        $orders = class_exists(\Modules\Ecommerce\Models\Order::class) && Schema::hasColumn('orders', 'user_id')
            ? \Modules\Ecommerce\Models\Order::with('items.product')->where('user_id', $user->id)->latest()->get()
            : collect();

        return view('frontend.buyer.orders', compact('user', 'orders'));
    }

    public function changePassword()
    {
        return view('frontend.buyer.change-password', ['user' => Auth::user()]);
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = Auth::user();
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        return back()->with('success', 'Password updated successfully!');
    }
}
