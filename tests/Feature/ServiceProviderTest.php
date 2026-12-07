<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\Registrar;
use RefactorCircus\Keystone\Auth\Authorizer;
use RefactorCircus\Keystone\Packages\PackageRegistry;
use RefactorCircus\Keystone\Testing\ConfigShape;
use RefactorCircus\Polycart\Domains\Cart\CartServiceProvider;
use RefactorCircus\Polycart\Domains\CartLine\Contracts\PriceResolver;
use RefactorCircus\Polycart\Domains\CartLine\Services\PurchasablePriceResolver;
use RefactorCircus\Polycart\Mcp\PolycartServer;
use RefactorCircus\Polycart\Polycart;
use RefactorCircus\Polycart\PolycartServiceProvider;

function packagePath(string $path): string
{
    return dirname(__DIR__, 2).'/'.$path;
}

/**
 * A fresh MCP registrar holding what Polycart registers with the shipped MCP
 * config as it reads under the given APP_ENV.
 */
function polycartMcpUnder(string $environment): Registrar
{
    /** @var array{mcp: array<string, mixed>} $config */
    $config = polycartConfigUnder($environment);

    config()->set('polycart.mcp', $config['mcp']);

    app()->instance(Registrar::class, $registrar = new Registrar);
    Mcp::clearResolvedInstance(Registrar::class);

    (fn () => $this->registerMcpServer())->call(new PolycartServiceProvider(app()));

    return $registrar;
}

/**
 * The shipped config as it reads under the given APP_ENV.
 *
 * @return array<string, mixed>
 */
function polycartConfigUnder(string $environment): array
{
    $previous = [$_SERVER['APP_ENV'] ?? null, $_ENV['APP_ENV'] ?? null, getenv('APP_ENV')];

    $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = $environment;
    putenv('APP_ENV='.$environment);

    try {
        /** @var array<string, mixed> */
        return require packagePath('config/polycart.php');
    } finally {
        [$server, $env, $putenv] = $previous;

        if ($server === null) {
            unset($_SERVER['APP_ENV']);
        } else {
            $_SERVER['APP_ENV'] = $server;
        }

        if ($env === null) {
            unset($_ENV['APP_ENV']);
        } else {
            $_ENV['APP_ENV'] = $env;
        }

        putenv($putenv === false ? 'APP_ENV' : 'APP_ENV='.$putenv);
    }
}

it('resolves the entry point as a singleton', function (): void {
    expect(app(Polycart::class))->toBe(app(Polycart::class));
});

it('merges the package config', function (): void {
    expect(config('polycart.default_type'))->toBe('cart')
        ->and(config('polycart.prune_after_days'))->toBe(30);
});

it('prices through purchasables by default', function (): void {
    expect(app(PriceResolver::class))->toBeInstanceOf(PurchasablePriceResolver::class);
});

it('publishes the config and migrations', function (string $tag): void {
    expect(ServiceProvider::pathsToPublish(PolycartServiceProvider::class, $tag))->not->toBeEmpty();
})->with(['polycart', 'polycart-config', 'polycart-migrations']);

it('publishes only the config and migrations under the polycart tag', function (): void {
    $sources = array_map(
        fn (string $path): string|false => realpath($path),
        array_keys(ServiceProvider::pathsToPublish(PolycartServiceProvider::class, 'polycart')),
    );

    expect($sources)->toEqualCanonicalizing([
        realpath(packagePath('config/polycart.php')),
        realpath(packagePath('database/migrations')),
    ]);
});

it('publishes no views or translations', function (): void {
    expect(ServiceProvider::publishableGroups())->not->toContain('polycart-views')
        ->and(ServiceProvider::publishableGroups())->not->toContain('polycart-lang')
        ->and(ServiceProvider::pathsToPublish(PolycartServiceProvider::class, 'polycart-views'))->toBe([])
        ->and(ServiceProvider::pathsToPublish(PolycartServiceProvider::class, 'polycart-lang'))->toBe([]);
});

it('loads no polycart views or translations', function (): void {
    expect(app('view')->getFinder()->getHints())->not->toHaveKey('polycart')
        ->and(app('translator')->getLoader()->namespaces())->not->toHaveKey('polycart');
});

it('registers no polycartCan Blade directive', function (): void {
    $directives = Blade::getCustomDirectives();

    expect($directives)->not->toHaveKey('polycartCan')
        ->and($directives)->not->toHaveKey('endpolycartCan')
        ->and($directives)->not->toHaveKey('unlesspolycartCan');
});

it('registers with the shared runtime, authorizing through the Gate by default', function (): void {
    $package = app(PackageRegistry::class)->get('polycart');

    $config = config('polycart');
    unset($config['authorization']);
    config()->set('polycart', $config);

    expect($package->server)->toBe(PolycartServer::class)
        ->and($package->label)->toBe('Polycart')
        ->and(Authorizer::for($package)->enabled())->toBeTrue();
});

it('ships a config with no dashboard sections', function (): void {
    $contents = (string) file_get_contents(packagePath('config/polycart.php'));

    /** @var array<string, mixed> $config */
    $config = require packagePath('config/polycart.php');

    expect($config)->not->toHaveKey('ui')
        ->and($config)->not->toHaveKey('atrium')
        ->and($contents)->not->toContain('PolycartSupportFeature')
        ->and(stripos($contents, 'atrium'))->toBeFalse()
        ->and(stripos($contents, 'dashboard'))->toBeFalse();
});

it('follows the suite config pattern', function (): void {
    ConfigShape::assertFollowsSuitePattern('polycart', packagePath('config/polycart.php'));
});

it('turns the JSON API and the web MCP route on by default, and says what describes them and how to guard them', function (): void {
    $contents = (string) file_get_contents(packagePath('config/polycart.php'));

    /** @var array{routes: array{enabled: bool}, mcp: array{web: array{enabled: bool}}, authorization: array{enabled: bool}} $config */
    $config = require packagePath('config/polycart.php');

    expect($config['routes']['enabled'])->toBeTrue()
        ->and($config['mcp']['web']['enabled'])->toBeTrue()
        ->and($config['authorization']['enabled'])->toBeTrue()
        ->and($contents)->toContain('openapi.json', 'client', 'auth:api', 'polycart.carts.*', 'every signed-in')
        ->and($contents)->not->toContain('can read and change every cart');
});

it('registers the JSON API and the web MCP server by default, and no local MCP server outside local development', function (): void {
    $mcp = polycartMcpUnder('production');

    expect(Route::has('polycart.carts.index'))->toBeTrue()
        ->and($mcp->getWebServer('mcp/polycart'))->not->toBeNull()
        ->and($mcp->getLocalServer('polycart'))->toBeNull()
        ->and(app('router')->getRoutes()->match(Request::create('/mcp/polycart', 'POST'))->gatherMiddleware())->toContain('auth:api');
});

it('registers the local MCP server when APP_ENV is local', function (): void {
    expect(polycartMcpUnder('local')->getLocalServer('polycart'))->not->toBeNull();
});

it('puts the JSON API and the MCP route behind Passport\'s auth:api guard by default', function (): void {
    /** @var array{routes: array{middleware: list<string>}, mcp: array{web: array{middleware: list<string>}}} $config */
    $config = require packagePath('config/polycart.php');

    expect($config['routes']['middleware'])->toBe(['api', 'auth:api'])
        ->and($config['mcp']['web']['middleware'])->toBe(['api', 'auth:api'])
        ->and(app('router')->getRoutes()->getByName('polycart.carts.index')?->gatherMiddleware())->toContain('api', 'auth:api');

    $this->getJson('/polycart/types')->assertUnauthorized();

    signInToApi();

    $this->getJson('/polycart/types')->assertOk();
});

it('still reads a published v2.0 config whose authorization is a plain bool', function (): void {
    $package = app(PackageRegistry::class)->get('polycart');

    config()->set('polycart.authorization', false);
    expect($package->authorizes())->toBeFalse();

    config()->set('polycart.authorization', true);
    expect($package->authorizes())->toBeTrue();
});

it('registers the stats and search routes only while the JSON API is on', function (): void {
    $routes = function (bool $enabled): array {
        app('router')->setRoutes(new RouteCollection);
        config()->set('polycart.routes.enabled', $enabled);

        app()->register(CartServiceProvider::class, force: true);
        app('router')->getRoutes()->refreshNameLookups();

        return ['stats' => Route::has('polycart.stats.show'), 'search' => Route::has('polycart.search.index')];
    };

    expect($routes(false))->toBe(['stats' => false, 'search' => false])
        ->and($routes(true))->toBe(['stats' => true, 'search' => true]);
});
