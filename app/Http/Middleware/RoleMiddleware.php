<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, $role): Response
    {
        if (!Auth::check()) {
            if ($role === 'admin') {
                return redirect()->route('admin.login');
            }

            if ($role === 'doctor') {
                return redirect()->route('doctor.login');
            }

            if ($role === 'agent') {
                return redirect()->route('agent.login');
            }

            return redirect()->route('login');
        }

        $user = Auth::user();
        if ($user->role !== $role) {
            // Redirect based on role
            if ($user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            } elseif ($user->role === 'doctor') {
                return redirect()->route('doctors.dashboard');
            } elseif ($user->role === 'agent') {
                return redirect()->route('agent.dashboard');
            } elseif ($user->role === 'seller') {
                return redirect()->route('ecommerce.seller.dashboard');
            } elseif ($user->role === 'supplier') {
                return redirect()->route('supplier.dashboard');
            } elseif ($user->role === 'hospital') {
                return redirect()->route('hospital.dashboard');
            } elseif ($user->role === 'buyer') {
                return redirect()->route('buyer.orders');
            }
            return redirect()->route('patient.dashboard');
        }

        return $next($request);
    }
}
