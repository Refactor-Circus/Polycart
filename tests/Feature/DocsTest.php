<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

function docsPath(string $path = ''): string
{
    return dirname(__DIR__, 2).($path === '' ? '' : '/'.$path);
}

function docsContents(string $path): string
{
    return (string) file_get_contents(docsPath($path));
}

/**
 * The README, the agent guides, the Boost skill and every guide in docs/.
 *
 * @return list<string>
 */
function packageDocs(): array
{
    $guides = array_map(
        fn (SplFileInfo $file): string => 'docs/'.$file->getFilename(),
        iterator_to_array(Finder::create()->files()->in(docsPath('docs'))->depth(0)->name('*.md')->sortByName(), false),
    );

    return ['README.md', 'CLAUDE.md', 'AGENTS.md', 'resources/boost/skills/polycart-development/SKILL.md', ...$guides];
}

it('leaves the audit trail component and the History nav item out of the code and docs', function (): void {
    $files = iterator_to_array(Finder::create()
        ->files()
        ->in([docsPath('src'), docsPath('resources'), docsPath('docs')])
        ->notPath('agent/specs')
        ->append([docsPath('README.md'), docsPath('CLAUDE.md')]), false);

    expect($files)->not->toBeEmpty();

    $offenders = [];

    foreach ($files as $file) {
        $contents = (string) file_get_contents((string) $file);

        foreach (['audit-trail', 'historyNavItem'] as $needle) {
            if (str_contains($contents, $needle)) {
                $offenders[] = str_replace(docsPath().'/', '', (string) $file).': '.$needle;
            }
        }
    }

    expect($offenders)->toBe([]);
});

it('documents the API, the MCP tools, the OpenAPI document and the client in the README', function (string $promise): void {
    expect(docsContents('README.md'))->toContain($promise);
})->with([
    'polycart.stats.show',
    'polycart.search.index',
    'cart-stats',
    'polycart.routes.enabled',
    'openapi.json',
    'createPolycartClient',
    'client:generate',
    'Atrium v2',
]);

it('says in the README that the API is on by default behind auth middleware and the authorization switch', function (): void {
    $readme = docsContents('README.md');

    expect($readme)
        ->toContain('**on by default**')
        ->toContain('polycart.authorization.enabled')
        ->toContain('POLYCART_MCP_LOCAL_ENABLED')
        ->toContain('auth middleware')
        ->toContain('"by_type"')
        ->toContain('"recent"');

    foreach (['## Atrium dashboard', 'Screen extensions', 'Operators', 'show_all'] as $removed) {
        expect($readme)->not->toContain($removed);
    }
});

it('describes no Atrium plugin in the docs', function (string $file): void {
    $contents = docsContents($file);

    $needles = [
        'src/Atrium',
        'ScreenAccess',
        '@polycartCan',
        'PolycartSupportFeature',
        'polycart.atrium',
        'polycart.ui',
        'polycart-views',
        'polycart-lang',
        'CartTypeRow',
        '`atrium`',
    ];

    $found = array_values(array_filter($needles, fn (string $needle): bool => str_contains($contents, $needle)));

    // The v1 screen keys, quoted as code or strings (route names such as polycart.carts.index are fine).
    preg_match_all('/[`\'"]polycart\.(?:carts?|types)[`\'"]/', $contents, $screenKeys);

    expect([...$found, ...$screenKeys[0]])->toBe([]);
})->with(packageDocs());

it('names none of the Keystone 2 history and Cortex helpers in the docs', function (): void {
    $removed = ['registerCortex', 'loadHistoryRoutes', 'CortexIntegration', 'Keystone\Audit', 'ListPolycartHistoryTool', 'withoutHistory'];

    $offenders = [];

    foreach (packageDocs() as $file) {
        $contents = docsContents($file);

        foreach ($removed as $needle) {
            if (str_contains($contents, $needle)) {
                $offenders[] = $file.': '.$needle;
            }
        }
    }

    expect($offenders)->toBe([])
        ->and(file_exists(docsPath('src/Mcp/Tools/ListPolycartHistoryTool.php')))->toBeFalse();
});

it('says Keen is installed with Polycart and serves its history, and Cortex pulls Polycart itself', function (): void {
    $readme = docsContents('README.md');

    expect($readme)
        ->toContain('installed with Polycart')
        ->toContain('polycart.audit.view')
        ->toContain('pulls Polycart')
        ->not->toContain('Without Keen');

    expect(docsContents('docs/cortex.md'))
        ->toContain('pulls Polycart')
        ->not->toContain('Cortex is optional');

    expect(docsContents('docs/sources-and-history.md'))
        ->toContain('RefactorCircus\Keen\Audit\Contracts\Auditable')
        ->toContain('RefactorCircus\Keen\Audit\AuditHooks')
        ->toContain('polycart.audit.view')
        ->not->toContain('without Keen installed');

    expect(docsContents('docs/roles-and-permissions.md'))->toContain('| `polycart.audit.view` |');

    expect(docsContents('resources/boost/skills/polycart-development/SKILL.md'))
        ->toContain('installed with Polycart')
        ->toContain('polycart.audit.view')
        ->not->toContain('Without Keen');

    expect(docsContents('AGENTS.md'))
        ->toContain('RefactorCircus\Keen\Audit\Contracts\Auditable')
        ->toContain('Keen::audits()')
        ->not->toContain('Package::audits()');
});

it('says in the config banners that Keen serves the history and Cortex pulls the package', function (): void {
    $config = docsContents('config/polycart.php');

    $audit = preg_match('/\| Audit\n.*?\*\//s', $config, $matches) === 1 ? $matches[0] : '';
    $cortex = preg_match('/\| Cortex\n.*?\*\//s', $config, $matches) === 1 ? $matches[0] : '';

    expect($audit)
        ->toContain('Keen')
        ->toContain('installed with Polycart')
        ->toContain('GET /polycart/history')
        ->toContain('list-polycart-history-tool')
        ->toContain('polycart.audit.view')
        ->and($cortex)
        ->toContain('pulls')
        ->not->toContain('is registered with it');
});

it('has an Unreleased CHANGELOG section for v3.0.0', function (): void {
    $changelog = docsContents('CHANGELOG.md');

    $section = preg_match('/^## \[Unreleased\].*?(?=^## \[)/ms', $changelog, $matches) === 1 ? $matches[0] : '';

    expect($section)
        ->toContain('To be released as v3.0.0')
        ->toContain('### Breaking')
        ->toContain('### Changed')
        ->toContain('`^3.0`')
        ->toContain('ListPolycartHistoryTool')
        ->toContain('polycart.audit.view')
        ->toContain('routes.middleware');
});

it('has an UPGRADE guide from 2.x to 3.0', function (): void {
    $upgrade = docsContents('UPGRADE.md');

    expect($upgrade)
        ->toContain('## Upgrading to 3.0 from 2.x')
        ->toContain('refactor-circus/keystone')
        ->toContain('refactor-circus/keen')
        ->toContain('php artisan migrate')
        ->toContain('GET /polycart/history')
        ->toContain('list-polycart-history-tool')
        ->toContain('ListPolycartHistoryTool')
        ->toContain('keen.history')
        ->toContain('polycart.audit.view')
        ->toContain('guardian:sync-permissions')
        ->toContain('`view` policy')
        ->toContain('POLYCART_CORTEX_ENABLED=false')
        ->toContain('routes.middleware');
});

it('logs requiring Keen against the dependencies standard', function (): void {
    $rows = array_values(array_filter(
        explode("\n", docsContents('docs/agent/standards-feedback.md')),
        fn (string $line): bool => str_contains($line, '| architecture/dependencies |') && str_contains($line, 'refactor-circus/keen'),
    ));

    expect($rows)->toHaveCount(1)
        ->and($rows[0])
        ->toContain('2026-12-09')
        ->toContain('Standards PR #4');
});

it('keeps CLAUDE.md and AGENTS.md identical', function (): void {
    expect(docsContents('CLAUDE.md'))->toBe(docsContents('AGENTS.md'));
});

it('documents the client regeneration for agents', function (string $file): void {
    expect(docsContents($file))
        ->toContain('composer client:generate')
        ->toContain('cart-stats')
        ->toContain('polycart.stats.show')
        ->toContain('polycart.search.index');
})->with(['AGENTS.md', 'resources/boost/skills/polycart-development/SKILL.md']);

it('has a v2.1.0 CHANGELOG section for Atrium 2.1 and the Passport default', function (): void {
    $changelog = docsContents('CHANGELOG.md');

    $section = preg_match('/^## \[v2\.1\.0\].*?(?=^## \[)/ms', $changelog, $matches) === 1 ? $matches[0] : '';

    expect($changelog)->toContain('compare/v2.1.0...main')
        ->and($section)
        ->not->toBe('')
        ->toContain('### Breaking')
        ->toContain('Atrium 2.1')
        ->toContain('`shared_api` `2.0`')
        ->toContain("['api', 'auth:api']")
        ->toContain('laravel/passport')
        ->toContain('passport:install');
});

it('has a v2.0.0 CHANGELOG section that points upgraders to Atrium v2 and the API switch', function (): void {
    $changelog = docsContents('CHANGELOG.md');

    $section = preg_match('/^## \[v2\.0\.0\].*?(?=^## \[)/ms', $changelog, $matches) === 1 ? $matches[0] : '';

    expect($section)
        ->not->toBe('')
        ->toContain('### Breaking')
        ->toContain('### Added')
        ->toContain('Atrium v2')
        ->toContain('polycart.routes.enabled')
        ->toContain('polycart-views')
        ->toContain('polycart-lang')
        ->toContain('polycart.stats.show')
        ->toContain('polycart.search.index')
        ->toContain('cart-stats')
        ->toContain('openapi.json')
        ->toContain('@refactor-circus/polycart-client');
});
