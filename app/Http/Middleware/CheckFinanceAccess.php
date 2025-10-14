<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckFinanceAccess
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

        // Only developer and finance can access finance features
        if (!$user->hasAnyRole(['developer', 'finance'])) {
            abort(403, 'Anda tidak memiliki akses untuk mengelola fitur finance. Hanya developer dan finance yang dapat mengakses fitur ini.');
        }

        return $next($request);
    }
}