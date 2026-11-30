<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->requiresTwoFactor() || $user->hasConfirmedTwoFactor()) {
            return $next($request);
        }

        if ($request->routeIs(
            'security.index',
            'security.logout-others',
            'security.sessions.destroy',
            'two-factor.*',
            'password.confirm',
            'password.confirmation',
            'password.confirm.store',
            'logout',
            'passkey.*',
            'user-password.update',
            'user-profile-information.update',
        )) {
            return $next($request);
        }

        return redirect()
            ->route('security.index')
            ->with('warning', 'Akses dibatasi. Aktifkan verifikasi dua langkah (2FA) terlebih dahulu untuk melanjutkan.');
    }
}
