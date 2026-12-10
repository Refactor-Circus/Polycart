# Polycart v3: move to Keystone 3, Keen 3 and Cortex 3

Ticket: [#16](https://github.com/Refactor-Circus/Polycart/issues/16)

## Goal

Move Polycart onto Keystone 3.0, Keen 3.0 and Cortex 3.0 so it can be released as v3.0.0 with the rest of the suite: history is served by Keen, Cortex pulls Polycart on its own, and Polycart requires Keen because it uses Keen's audit API.

## Acceptance criteria

1. `composer.json` `require` has `refactor-circus/keystone` `^3.0` and `refactor-circus/keen` `^3.0`, and no other `refactor-circus/*` package; `require-dev` has `refactor-circus/cortex` `^3.0` and no `refactor-circus/keen`; `suggest` names neither Keen nor Cortex; `extra.branch-alias.dev-main` is `3.0.x-dev`. `tests/Feature/ComposerTest.php` asserts each of these.
2. No file under `src/`, `config/`, `workbench/` or `tests/` (except the absence checks in `tests/Feature/DocsTest.php`) names `RefactorCircus\Keystone\Audit`, `RefactorCircus\Keystone\Cortex`, `registerCortex`, `loadHistoryRoutes`, `withoutHistory`, `ListHistoryTool` or `ListPolycartHistoryTool`; the eleven `Auditable` events and both label hooks import `RefactorCircus\Keen\…`.
3. `src/Mcp/Tools/ListPolycartHistoryTool.php` is deleted and no tool in `PolycartServer::TOOLS` is named `list-polycart-history-tool`; with `polycart.audit.enabled` on, the server's context still offers `list-polycart-history-tool` (added by Keen).
4. `route('polycart.history.index', absolute: false)` is `/polycart/history`, and a cart's history (`subject_type`, `subject_id`) is served by that route and by `list-polycart-history-tool` with the `line.added` entry; with `polycart.audit.enabled` false, no Polycart entry is written, the tool is not offered and the route answers 404.
5. Carts and lines keep their audit labels under Keen 3 (`subject_label` is the cart's label; a custom line its description, any other `{Purchasable} #{id}`), registered only while `Keen::audits()` is true for `polycart`, with Keen called directly (no `bound()` or `class_exists()` guard). (D-001)
6. The base `TestCase` registers `KeenServiceProvider` and Keen's migrations for every suite (`KeenTestCase` folded into it); tests that count queries (`PerformanceTest`, and `StatsTest`/`SharingTest` where they count) set `polycart.audit.enabled` false. (D-001)
7. With Cortex 3 loaded (`tests/Cortex`), the `polycart` server and every tool in `PolycartServer::TOOLS` are in Cortex's registries, `list-polycart-history-tool` is offered while Polycart audits, `polycart.cortex.tools`/`tags`/`enabled` still apply through `Cortex::packages()->for()`, and an agent's cart tool call still records `cortex` as the source.
8. Polycart registers its history rule with `Keen::authorizeHistory('polycart', …)` in `boot()`, and `PolycartAbilities` defines `polycart.audit.view` (granted to `admin`). With authorization on: a guest is refused; the whole history answers 403 without `polycart.audit.view` and 200 with it; one cart's history answers 403 for a user without `view` on the cart and 200 for its owner; a class-string subject is decided by `viewAny`. With `polycart.authorization.enabled` off every signed-in user may read it. (D-002)
9. `config/polycart.php` keeps its `audit` and `cortex` sections and `['api', 'auth:api']` middleware lists; their banners say Keen serves the history (guarded by `polycart.audit.view`) and Cortex pulls the package, and `ConfigShape::assertFollowsSuitePattern('polycart', …)` still passes.
10. `CHANGELOG.md` "Unreleased" says "To be released as v3.0.0" with Breaking and Changed entries; `UPGRADE.md` has "Upgrading to 3.0 from 2.x" covering: the Keystone/Keen 3 requirement and Keen's migrations, history now served by Keen (same route and tool names, `ListPolycartHistoryTool` removed, `keen.history` config), the whole history now needing the new `polycart.audit.view` ability (grant it; with Guardian run `guardian:sync-permissions`) and one cart's history its `view` policy, Cortex registration automatic (`POLYCART_CORTEX_ENABLED=false` to opt out), and `routes.middleware` as a list of strings.
11. `README.md`, `docs/*.md`, `CLAUDE.md` and the Boost skill (`resources/boost/skills/polycart-development/SKILL.md`) no longer name `registerCortex`, `loadHistoryRoutes`, `CortexIntegration`, `Keystone\Audit`, `ListPolycartHistoryTool` or `withoutHistory`, say Keen is installed with Polycart (not optional) and that Cortex pulls Polycart itself, and `docs/roles-and-permissions.md` lists `polycart.audit.view`; a `tests/Feature/DocsTest.php` case asserts those names are absent from `packageDocs()`.
12. `docs/agent/standards-feedback.md` has a row for requiring Keen against `architecture/dependencies` ("optional integrations kept out of require"), citing the suite decision of 2026-12-09 and Standards PR #4.
13. `composer test` (PHPStan, Pint, type coverage at 100, Pest) passes against the v3 Keystone, Keen and Cortex builds.

## Design

- **Provider.** `PolycartServiceProvider::boot()` drops `registerCortex()` (and its comment) and `loadHistoryRoutes()`. Nothing replaces them.
- **Label hooks.** `CartServiceProvider` and `CartLineServiceProvider` keep their `booted()` callbacks, now `if (! Keen::audits($this->package())) return;` then `$this->app->make(\RefactorCircus\Keen\Audit\AuditHooks::class)->label(...)`. No `bound()` guard: Keen is required and always loaded (D-001).
- **History rule.** `PolycartServiceProvider::boot()` registers, beside `PolycartAbilities::define()`, `Keen::authorizeHistory('polycart', static fn (?Authenticatable $user, Model|string|null $subject): bool => …)` in Cortex's shape: guest → false; `polycart` package not authorizing → true; `null` → `app(Permissions::class)->allows($user, 'polycart.audit.view')`; a `Model` → `Gate::forUser($user)->allows('view', $subject)`; a class-string → `viewAny`. `PolycartAbilities::ABILITIES` gains `'polycart.audit.view' => "Read Polycart's whole history in the audit log."` (admin only) (D-002).
- **Events.** Swap `use RefactorCircus\Keystone\Audit\Contracts\Auditable;` for `use RefactorCircus\Keen\Audit\Contracts\Auditable;` in the eleven events; no other change.
- **Tests.**
  - `ComposerTest`: rename/rewrite "requires Keystone and no other suite package" (Keystone and Keen), "requires Passport … Keystone 2.1" (`^3.0`), "builds against Cortex and Keen" (Cortex `^3.0` dev only); add suggest and branch-alias assertions.
  - `TestCase`: register `KeenServiceProvider` and load Keen's migrations; delete `KeenTestCase` and point `uses()` for `Keen` at `TestCase`; `polycart.audit.enabled` false in the query-count tests (D-001).
  - `Feature/HistoryTest`: criterion 3's `TOOLS` check by tool name, and the criterion 8 rule cases with authorization on (`FakePermissions` grants `polycart.audit.view`).
  - `Keen/HistoryTest`: drop the `ListPolycartHistoryTool` import; find Keen's tool on the server by name (`list-polycart-history-tool`) and call it through `McpTools::call()`, which takes a tool instance in Keystone 3; add the route-name assertion.
  - `CortexTestCase` inherits Keen from `TestCase`; `CortexTest` uses `PolycartServer::TOOLS` directly, asserts `list-polycart-history-tool` is offered, and switches `CortexIntegration::for()` to `Cortex::packages()->for()`.
  - `DocsTest`: one case for criterion 10, plus `src/Mcp/Tools/ListPolycartHistoryTool.php` not existing (criterion 3).
- **Docs.** README history and MCP tool sections: Keen (installed with Polycart) serves `GET /polycart/history` and `list-polycart-history-tool`; Keystone section no longer lists Cortex or history helpers. `docs/cortex.md`: Cortex pulls Polycart from the registry; the Sources section names Cortex, not Keystone's `CortexIntegration`. `docs/sources-and-history.md`: Keen's `Auditable`/`AuditHooks`. `docs/roles-and-permissions.md`: the history row needs `polycart.audit.view` for the whole history and `view` on the cart for one cart's, and the abilities table lists `polycart.audit.view`. `CLAUDE.md`: drop Cortex and history from the base helpers and `ListPolycartHistoryTool` from cross-domain code.

## Out of scope

- Changing the `audit` or `cortex` config keys, the history route path or tool name, or `src/Mcp/Request.php`'s `cortex` surface handling (Keystone 3's `Surface::entered() ?? 'mcp'` keeps it working; covered by criterion 7).
- Tagging or releasing v3.0.0, and the Atrium module (`atrium/`, `dist/atrium/`), `openapi.json` and `client/`: no JSON API route Polycart declares changes (`/history` comes from Keen; if the OpenAPI staleness test disagrees, regenerate with `composer client:generate`).

## Risks and open questions

- **Builds against unmerged worktrees.** Keystone #21, Keen #15 and Cortex #24 are open; the build installs them through `composer.local.json` path repositories. API drift in those PRs before merge would need a follow-up.
- **Keen is always installed now.** Hosts get Keen's own API, MCP server and migrations with Polycart, and whole-history reads need the new `polycart.audit.view`. UPGRADE.md names both.
- **OpenAPI document.** If Scramble documented `/polycart/history` from Keystone's controller, `openapi.json` and `client/` must be regenerated without it or with Keen's; the existing staleness test decides.

## Addendum (2026-12-09)

User decisions from the cross-package consistency review:

- **D-001:** every suite loads Keen's provider in the base `TestCase`; query-count tests turn `polycart.audit.enabled` off; the label hooks call Keen directly with no runtime guard. The former criterion 6 ("without Keen's provider registered…") is dropped and replaced by the new criterion 6.
- **D-002:** Polycart registers its own history rule with `Keen::authorizeHistory('polycart', …)`: `polycart.audit.view` for the whole history, the record's `view` policy for one record, `viewAny` for a class-string. New criterion 8; criteria 9–13 renumbered from 8–12; UPGRADE (criterion 10) and docs (criterion 11) say so.
