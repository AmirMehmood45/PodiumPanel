<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class CheckTwoFactor
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->two_factor_confirmed_at) {
            if (!$request->session()->has('two_factor_authenticated')) {
                // Ignore the 2FA routes themselves
                if ($request->routeIs('client.two-factor.challenge') || 
                    $request->routeIs('client.two-factor.verify') ||
                    $request->routeIs('logout')) {
                    return $next($request);
                }

                $request->session()->put('url.intended', $request->fullUrl());

                return redirect()->route('client.two-factor.challenge');
            }
        }

        return $next($request);
    }
}
