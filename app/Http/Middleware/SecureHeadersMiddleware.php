<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecureHeadersMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // If the response is a standard HTTP response that accepts headers
        if (method_exists($response, 'header')) {
            // Anti-Clickjacking
            $response->header('X-Frame-Options', 'SAMEORIGIN');
            
            // Strict-Transport-Security (HSTS)
            $response->header('Strict-Transport-Security', config('security.headers.hsts'));
            
            // Content Security Policy
            $response->header('Content-Security-Policy', config('security.headers.content_security_policy'));

            // Prevent MIME-sniffing
            $response->header('X-Content-Type-Options', 'nosniff');

            // Keep cross-origin navigation from leaking full paths.
            $response->header('Referrer-Policy', config('security.headers.referrer_policy'));

            // Disable browser capabilities the billing app does not require by default.
            $response->header('Permissions-Policy', config('security.headers.permissions_policy'));

            // Prevent XSS reflection
            $response->header('X-XSS-Protection', '1; mode=block');
        }

        // Try to strip information leaking headers from the response object
        if (method_exists($response, 'headers')) {
            $response->headers->remove('X-Powered-By');
            $response->headers->remove('Server');
        }
        
        // Also tell PHP to remove X-Powered-By if set natively
        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
            header_remove('Server');
        }

        return $response;
    }
}
