<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Penjaga halaman admin.
 * Hanya pengguna yang sudah login DAN role-nya 'admin' yang boleh lewat.
 */
class HanyaAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()?->isAdmin()) {
            if ($request->user() && !$request->expectsJson() && $request->isMethod('GET')) {
                return response()->view('auth.admin-terlarang', [], 403);
            }
            abort(403);
        }

        return $next($request);
    }
}
