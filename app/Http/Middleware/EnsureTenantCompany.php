<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantCompany
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        // Super admin bypasses tenant check
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        if (! $user->company_id) {
            abort(403, 'Your account is not assigned to any company. Contact super admin.');
        }

        return $next($request);
    }
}
