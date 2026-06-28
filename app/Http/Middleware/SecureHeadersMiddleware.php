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
            $response->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            
            // Content Security Policy
            $response->header('Content-Security-Policy', "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.bunny.net; font-src 'self' https://fonts.bunny.net; img-src 'self' data:; connect-src 'self' wss:; frame-src 'self'; frame-ancestors 'self'; form-action 'self';");

            // Prevent MIME-sniffing
            $response->header('X-Content-Type-Options', 'nosniff');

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
