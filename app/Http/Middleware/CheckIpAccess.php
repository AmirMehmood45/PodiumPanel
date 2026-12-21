<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\IpAccess;
use Symfony\Component\HttpFoundation\Response;

class CheckIpAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();

        // Check if blacklisted
        $blacklisted = IpAccess::where('ip_address', $ip)->where('type', 'blacklist')->exists();
        if ($blacklisted) {
            abort(403, 'Your IP address has been banned from accessing this service.');
        }

        return $next($request);
    }
}
