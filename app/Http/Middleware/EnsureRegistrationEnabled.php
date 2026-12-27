<?php

namespace App\Http\Middleware;

use App\Domain\Store\StoreSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRegistrationEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('register', 'register.store')) {
            abort_unless(StoreSettings::current()->registration_enabled, 404);
        }

        return $next($request);
    }
}
