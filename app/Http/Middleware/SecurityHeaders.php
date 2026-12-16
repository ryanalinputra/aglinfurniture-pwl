<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $isViteHot = app()->environment('local') && is_file(public_path('hot'));
        $viteHttp = $isViteHot ? ' http://localhost:5173 http://127.0.0.1:5173' : '';
        $viteWs = $isViteHot ? ' ws://localhost:5173 ws://127.0.0.1:5173' : '';

        $csp = implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "object-src 'none'",
            "img-src 'self' data: blob:",
            "font-src 'self' data:{$viteHttp}",
            "style-src 'self' 'unsafe-inline'{$viteHttp}",
            "script-src 'self' 'unsafe-eval' 'unsafe-inline'{$viteHttp}",
            "connect-src 'self'{$viteHttp}{$viteWs}",
        ]);
        $response->headers->set('Content-Security-Policy', $csp);

        if ($request->user() !== null) {
            $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
            if (
                $contentType === ''
                || str_contains($contentType, 'text/html')
                || str_contains($contentType, 'application/json')
            ) {
                $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
                $response->headers->set('Pragma', 'no-cache');
            }
        }

        return $response;
    }
}
