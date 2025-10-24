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

        // Allow view access for developer, superadmin, operator, and finance roles
        if (!in_array($user->role, ['developer', 'superadmin', 'operator', 'finance'])) {
            abort(403, 'Anda tidak memiliki akses untuk melihat orders. Hanya developer, superadmin, operator, dan finance yang dapat mengakses.');
        }

        return $next($request);
    }
}
