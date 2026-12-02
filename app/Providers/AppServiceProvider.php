<?php

namespace App\Providers;

use App\Modules\Identity\Claims\IdentityClaimsResolver;
use App\Http\Middleware\EnsureIdentityIsActive;
use Bambamboole\LaravelOidc\Server\Scopes\Contracts\ClaimsResolver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $screenMiddleware = (array) config('oidc.routes.screen_middleware', []);
        $this->app['config']->set('oidc.routes.screen_middleware', [
            ...$screenMiddleware,
            EnsureIdentityIsActive::class,
        ]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->singleton(ClaimsResolver::class, IdentityClaimsResolver::class);
    }
}
