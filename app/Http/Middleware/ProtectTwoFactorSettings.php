<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProtectTwoFactorSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs(
            'two-factor.enable', 'two-factor.disable', 'two-factor.confirm', 'two-factor.qr-code',
            'two-factor.secret-key', 'two-factor.recovery-codes', 'two-factor.regenerate-recovery-codes',
        )) {
            return $next($request);
        }

        $user = $request->user();
        abort_unless($user instanceof User && $user->isOwner(), 403);
        abort_if($request->routeIs('two-factor.disable'), 403);

        if ($user->hasEnabledTwoFactorAuthentication()) {
            abort_unless(
                $request->routeIs('two-factor.recovery-codes', 'two-factor.regenerate-recovery-codes')
                    && $request->session()->get('two_factor_proof') === RequireOwnerTwoFactor::proof($user),
                403,
            );
        }

        return $next($request);
    }
}
