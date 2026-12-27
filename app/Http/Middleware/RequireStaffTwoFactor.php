<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireStaffTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isStaff(), 403);

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('account')->with('notice', 'Yönetim erişimi için iki adımlı doğrulamayı etkinleştirin.');
        }

        if ($request->session()->get('two_factor_proof') !== self::proof($user)) {
            return redirect()->route('account')->with('notice', 'Yönetim erişimi için çıkış yapıp iki adımlı doğrulamayla yeniden giriş yapın.');
        }

        return $next($request);
    }

    public static function proof(User $user): string
    {
        return hash('sha256', $user->id.':'.$user->two_factor_secret);
    }
}
