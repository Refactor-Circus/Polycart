<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Authorization\Abilities;
use RefactorCircus\Keystone\Authorization\Contracts\Permissions;
use RefactorCircus\Keystone\Packages\Package;
use RefactorCircus\Keystone\Packages\PackageRegistry;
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
            ->authorization()
            ->feature('api', config: 'routes.enabled', default: true)
            ->feature('mcp', config: 'mcp.web.enabled', default: true)
            ->feature('history.api', config: 'keen.history.routes', default: false, strict: true)
            ->feature('history.mcp', config: 'keen.history.mcp', default: false, strict: true)
            ->feature('cortex', config: 'cortex.enabled', default: true, everyone: true)
            ->feature('keen', config: 'audit.enabled', default: true, everyone: true)
            ->feature('spotlight', config: 'spotlight.enabled', default: true);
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

        // Polycart serves its Keen history route and tool, and decides who reads it.
        $this->registerHistoryRule();
        $this->loadApiRoutesFrom(static function (): void {
            Keen::historyRoutes('polycart');
        });

        // The Cart policy is registered for the base model, so it covers
        // every type's subclass.
        $this->registerPolicies();
        $this->registerMcpServer();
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

    /**
     * Who may read Polycart's history, which Polycart serves through Keen
     * (`GET /polycart/history` and `list-polycart-history-tool`, each while
     * its `polycart.keen.history.*` flag is on): one record's
     * history, such as a cart's, needs `view` on it (`viewAny` on its class
     * once it is gone), the whole history the `polycart.audit.view` ability.
     * Guests are refused. With `polycart.authorization.enabled` off every
     * signed-in user may read it.
     */
    private function registerHistoryRule(): void
    {
        Keen::authorizeHistory('polycart', static function (?Authenticatable $user, Model|string|null $subject): bool {
            if ($user === null) {
                return false;
            }

            if (! app(PackageRegistry::class)->get('polycart')->authorizes()) {
                return true;
            }

            if ($subject === null) {
                return app(Permissions::class)->allows($user, 'polycart.audit.view');
            }

            return Gate::forUser($user)->allows($subject instanceof Model ? 'view' : 'viewAny', $subject);
        });
    }
}
