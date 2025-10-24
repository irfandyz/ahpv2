<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMasterDataAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        
        // Check if user is authenticated
        if (!$user) {
            return redirect()->route('login');
        }
        
        // Check if user has access to master data (developer, operator, finance, sales, manager_operation)
        if (!$user->hasAnyRole(['developer', 'operator', 'finance', 'sales', 'manager_operation'])) {
            abort(403, 'Anda tidak memiliki akses untuk mengakses halaman master data.');
        }
        
        return $next($request);
    }
}
