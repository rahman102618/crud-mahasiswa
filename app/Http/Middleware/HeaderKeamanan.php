<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', $request->routeIs('password.reset', 'sandi.reset') ? 'no-referrer' : 'same-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');

        // Halaman membawa token dan kunci sesi; jangan simpan di shared cache.
        $type = strtolower((string) $response->headers->get('Content-Type'));
        if (str_contains($type, 'text/html') || str_contains($type, 'application/json') || $response->isRedirection()) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
