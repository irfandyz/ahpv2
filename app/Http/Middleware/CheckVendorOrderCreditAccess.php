<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckVendorOrderCreditAccess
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

        // Check if user can access vendor order credits (developer, operator, manager_operation, finance)
        if (!$user->hasAnyRole(['developer', 'operator', 'manager_operation', 'finance'])) {
            abort(403, 'Anda tidak memiliki akses untuk mengakses Vendor Order Credits. Hanya developer, operator, manager_operation, dan finance yang dapat mengakses.');
        }

        return $next($request);
    }
}
