<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckContentManagementAccess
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

        // Only developer and manager_operation can manage content (Dictionary, Experience, News & Articles)
        if (!$user->hasAnyRole(['developer', 'manager_operation'])) {
            abort(403, 'You do not have permission to manage content. Only developer and manager_operation can perform this action.');
        }

        return $next($request);
    }
}