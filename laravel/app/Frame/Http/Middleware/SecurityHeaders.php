<?php

declare(strict_types=1);

namespace App\Frame\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Strict security headers for production responses.
 *
 * Wired in bootstrap/app.php → withMiddleware()->append(SecurityHeaders::class).
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $headers = [
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), geolocation=(), microphone=()',
            'X-XSS-Protection' => '0',
        ];

        if (config('app.env') === 'production' && $request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=63072000; includeSubDomains; preload';
        }

        // Default CSP for the API + Livewire shell. Overridden per-route if needed.
        $csp = "default-src 'self'; ".
               "script-src 'self' 'unsafe-inline' 'unsafe-eval'; ".
               "style-src 'self' 'unsafe-inline'; ".
               "img-src 'self' data: blob:; ".
               "font-src 'self' data:; ".
               "connect-src 'self'; ".
               "worker-src 'self' blob:";
        $headers['Content-Security-Policy'] = $csp;

        foreach ($headers as $k => $v) {
            $response->headers->set($k, $v, false);
        }

        return $response;
    }
}
