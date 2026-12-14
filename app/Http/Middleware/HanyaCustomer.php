<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class HanyaCustomer
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->role === 'customer', 403);

        if (!$request->user()->hasVerifiedEmail()) {
            return redirect()->guest(route('otp.form'));
        }

        return $next($request);
    }
}
