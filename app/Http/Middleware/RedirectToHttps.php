<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToHttps
{
    /**
     * Paksa HTTPS saat APP_URL sudah https. Ini penting untuk Passkey/WebAuthn
     * karena browser memblokir WebAuthn pada origin http (selain localhost).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $appUrl = (string) config('app.url');
        $forwardedProto = strtolower((string) $request->header('X-Forwarded-Proto'));

        if ($request->isSecure() || $forwardedProto === 'https') {
            return $next($request);
        }

        if (str_starts_with($appUrl, 'https://')) {
            $status = $request->isMethod('GET') || $request->isMethod('HEAD') ? 302 : 308;

            return redirect()->secure($request->getRequestUri(), $status);
        }

        return $next($request);
    }
}
