<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class CheckSubAccountPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $permission
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = Auth::user();

        if ($user && $user->isSubAccount()) {
            $permissions = $user->subAccountPermissions;

            if (!$permissions || !$permissions->{$permission}) {
                abort(403, 'You do not have permission to access this area.');
            }
        }

        return $next($request);
    }
}
