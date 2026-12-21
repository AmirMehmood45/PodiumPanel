<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ZeroTrustMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission = null): Response
    {
        if (!\Illuminate\Support\Facades\Auth::check()) {
            abort(403, 'Unauthorized access - Zero Trust Policy enforced.');
        }

        if ($permission && !\Illuminate\Support\Facades\Auth::user()->can($permission)) {
            \Illuminate\Support\Facades\Log::warning('ZeroTrust Policy Violation: Unauthorized access attempt', [
                'user_id' => \Illuminate\Support\Facades\Auth::id(),
                'ip' => $request->ip(),
                'required_permission' => $permission,
                'url' => $request->url()
            ]);
            abort(403, 'Access Denied - You lack the required permissions for this action.');
        }

        return $next($request);
    }
}
