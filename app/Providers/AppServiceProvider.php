<?php

namespace App\Providers;

use App\Modules\Identity\Claims\IdentityClaimsResolver;
use App\Modules\Identity\Actions\ResetIdentityUserPassword;
use App\Layouts\IdentityAuthLayout;
use App\Http\Middleware\EnsureIdentityIsActive;
use Bambamboole\LaravelOidc\Server\Scopes\Contracts\ClaimsResolver;
use Bambamboole\LaravelOidc\Server\Shared\Users\ResetUserPassword;
use Illuminate\Support\ServiceProvider;
use Lattice\Core\Facades\Lattice;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ResetUserPassword::class, ResetIdentityUserPassword::class);

        $screenMiddleware = (array) config('oidc.routes.screen_middleware', []);
        $this->app['config']->set('oidc.routes.screen_middleware', [
            ...$screenMiddleware,
            EnsureIdentityIsActive::class,
        ]);
        // Lattice's locale middleware otherwise only allows English and can
        // override APP_LOCALE based on the browser's Accept-Language header.
        $this->app['config']->set('lattice.i18n.locales', ['es']);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->singleton(ClaimsResolver::class, IdentityClaimsResolver::class);
        Lattice::layouts(IdentityAuthLayout::class);
    }
}
