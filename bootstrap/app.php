<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'customer' => \App\Http\Middleware\HanyaCustomer::class,
            'admin' => \App\Http\Middleware\HanyaAdmin::class,
        ]);
        // Di belakang Cloudflare Tunnel: IP asli tamu ada di X-Forwarded-For dari
        // cloudflared (127.0.0.1). Tanpa ini semua tamu terbaca 127.0.0.1 sehingga
        // throttle tamu (masuk/daftar/RSVP) jadi satu ember global untuk semua orang.
        $middleware->trustProxies(at: ['127.0.0.1', '::1'], headers: Request::HEADER_X_FORWARDED_FOR);
        $middleware->web(append: [\App\Http\Middleware\HeaderKeamanan::class, \App\Http\Middleware\Aman::class]);
        $middleware->validateCsrfTokens(except: ['midtrans/notifikasi']);
        $middleware->redirectGuestsTo('/masuk');
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->isAdmin() ? route('admin.dashboard') : route('akun.index'));
        $middleware->authenticateSessions();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password', 'password_confirmation', 'password_lama', 'kode', 'kode_reset']);
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->expectsJson());
    })->create();
