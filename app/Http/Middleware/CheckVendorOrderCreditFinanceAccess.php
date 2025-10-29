<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckVendorOrderCreditFinanceAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Check if user can access vendor order credits in finance section (finance, developer)
        if (!$user->hasAnyRole(['finance', 'developer'])) {
            abort(403, 'Anda tidak memiliki akses untuk mengakses Vendor Order Credits di section Finance. Hanya finance dan developer yang dapat mengakses.');
        }

        return $next($request);
    }
}
