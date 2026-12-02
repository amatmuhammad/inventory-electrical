<?php

namespace App\Providers;

use App\Enums\RoleEnum;
use App\Listeners\RecordFailedLogin;
use App\Listeners\RecordLogout;
use App\Listeners\RecordSuccessfulLogin;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Passkeys\Passkeys;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (str_contains(config('app.url'), 'ngrok')) {
            URL::forceScheme('https');
        }

        if (str_contains(request()->getHost(), 'devtunnels.ms') || str_contains(request()->getHost(), 'ngrok')) {
            URL::forceScheme('https');
        }

        if (request()->header('X-Forwarded-Proto') === 'https' || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        $this->configureLocalPasskeys();

        // Passkey adalah opsi login, jadi status akun tetap harus diperiksa
        // sebelum sesi passkey dibuat.
        Passkeys::authorizeLoginUsing(
            fn ($request, $user): bool => $user instanceof User && $user->is_active && ! $user->isLocked()
        );

        Paginator::useBootstrapFive();
        Paginator::defaultView('pagination.ei');

        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasRole(RoleEnum::SUPER_ADMIN->value) ? true : null;
        });

        // Hanya Super Admin yang boleh mengatur hak akses pengguna lain.
        Gate::define('permissions.manage', fn (User $user): bool => $user->isSuperAdmin());

        Event::listen(Failed::class, RecordFailedLogin::class);
        Event::listen(Login::class, RecordSuccessfulLogin::class);
        Event::listen(Logout::class, RecordLogout::class);
    }

    /**
     * Saat development, samakan relying party passkey dengan host yang benar-benar
     * dipakai (localhost, 127.0.0.1, atau domain *.test). Tanpa ini passkey gagal
     * ketika aplikasi dibuka lewat virtual host Laragon padahal APP_URL berbeda.
     */
    private function configureLocalPasskeys(): void
    {
        if (! $this->app->environment('local') || $this->app->runningInConsole() || $this->app->runningUnitTests()) {
            return;
        }

        if (! $this->app->bound('request')) {
            return;
        }

        $request = $this->app->make('request');
        $host = $request->getHost();

        $isLocalHost = $host === 'localhost'
            || $host === '127.0.0.1'
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.local');

        if (! $isLocalHost) {
            return;
        }

        $origin = $request->getSchemeAndHttpHost();

        config([
            'fortify.passkeys.relying_party_id' => $host,
            'fortify.passkeys.allowed_origins' => [$origin],
            'passkeys.relying_party_id' => $host,
            'passkeys.allowed_origins' => [$origin],
        ]);
    }
}
