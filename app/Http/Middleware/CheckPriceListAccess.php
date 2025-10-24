<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPriceListAccess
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

        // Check if user can perform CRUD operations on price lists (developer, operator, sales, manager_operation)
        if (!$user->hasAnyRole(['developer', 'operator', 'sales', 'manager_operation'])) {
            abort(403, 'Anda tidak memiliki akses untuk mengelola price lists. Hanya developer, operator, sales, dan manager_operation yang dapat mengakses.');
        }

        return $next($request);
    }
}
