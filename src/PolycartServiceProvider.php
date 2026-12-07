<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart;

use RefactorCircus\Keystone\Authorization\Abilities;
use RefactorCircus\Keystone\Packages\Package;
use RefactorCircus\Keystone\Support\PackageServiceProvider;
use RefactorCircus\Polycart\Domains\DomainServiceProvider;
use RefactorCircus\Polycart\Mcp\PolycartServer;
use RefactorCircus\Polycart\Support\Authorization\PolycartAbilities;

class PolycartServiceProvider extends PackageServiceProvider
{
    /**
     * Polycart authorizes calls through the Gate unless an application turns
     * `polycart.authorization.enabled` off.
     */
    protected function definition(): Package
    {
        return Package::make('polycart', __NAMESPACE__)
            ->label('Polycart')
            ->server(PolycartServer::class)
            ->authorization();
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/polycart.php', 'polycart');

        $this->registerPackage();

        $this->app->register(DomainServiceProvider::class);

        $this->app->singleton(Polycart::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The abilities Polycart checks, for a role store to list and grant.
        PolycartAbilities::define($this->app->make(Abilities::class));

        // The Cart policy is registered for the base model, so it covers
        // every type's subclass.
        $this->registerPolicies();
        $this->registerMcpServer();

        // Cortex is optional: agents get the cart tools only when it is loaded.
        $this->registerCortex();

        $this->loadHistoryRoutes();
        $this->registerNotFoundResponses();

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/polycart.php' => config_path('polycart.php'),
        ], ['polycart', 'polycart-config']);

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['polycart', 'polycart-migrations']);
    }
}
