<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));

        Fortify::redirects('login', '/dashboard');
        Fortify::redirects('logout', '/login');

        // Login hanya melalui passkey. Endpoint password Fortify tetap ada
        // karena dipakai internal, tetapi tidak pernah bisa menghasilkan sesi.
        Fortify::authenticateUsing(fn () => null);

        RateLimiter::for('login', function (Request $request): Limit {
            $key = Str::transliterate(Str::lower((string) $request->input('email')).'|'.$request->ip());

            return Limit::perMinutes(15, 5)
                ->by($key)
                ->response(function (): void {
                    abort(429, 'Terlalu banyak percobaan login. Coba lagi dalam 15 menit.');
                });
        });

        RateLimiter::for('passkeys', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });
    }
}
