<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckOrderViewAccess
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

        // Allow view access for developer, operator, finance, sales, and manager_operation roles
        if (!in_array($user->role, ['developer', 'operator', 'finance', 'sales', 'manager_operation'])) {
            abort(403, 'Anda tidak memiliki akses untuk melihat orders. Hanya developer, operator, finance, sales, dan manager_operation yang dapat mengakses.');
        }

        return $next($request);
    }
}
