<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAnalyticsAccess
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
        
        // Check if user has access to analytics (developer, superadmin, operator, finance)
        if (!$user->hasAnyRole(['developer', 'superadmin', 'operator', 'finance'])) {
            abort(403, 'Anda tidak memiliki akses untuk mengakses halaman analytics.');
        }
        
        return $next($request);
    }
}
