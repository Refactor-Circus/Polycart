# Build

## Group 1

Move the code and tests to Keystone 3, Keen 3 and Cortex 3 (criteria 1-8, 13).

### Files

- `composer.json`: `refactor-circus/keystone` and `refactor-circus/keen` `^3.0` in `require`; `refactor-circus/cortex` `^3.0` in `require-dev`; Keen dropped from `require-dev`; `suggest` removed (it held only Keen and Cortex); `dev-main` aliased to `3.0.x-dev`.
- `src/PolycartServiceProvider.php`: `registerCortex()` and `loadHistoryRoutes()` gone; a private `registerHistoryRule()`, called beside `PolycartAbilities::define()`, registers `Keen::authorizeHistory('polycart', …)` in Cortex's shape (D-002).
- `src/Mcp/PolycartServer.php`: `ListPolycartHistoryTool` and its `// History` group removed from `TOOLS`. `src/Mcp/Tools/ListPolycartHistoryTool.php` deleted.
- `src/Domains/Cart/CartServiceProvider.php`, `src/Domains/CartLine/CartLineServiceProvider.php`: Keen's `AuditHooks` behind `Keen::audits($this->package())`, with no `bound()` guard (D-001).
- The eleven `Auditable` events import `RefactorCircus\Keen\Audit\Contracts\Auditable`.
- `src/Support/Authorization/PolycartAbilities.php`: `polycart.audit.view` (admin only).
- `tests/TestCase.php` registers `KeenServiceProvider` and loads Keen's migrations; `tests/KeenTestCase.php` deleted; `tests/Pest.php` runs `Keen` on `TestCase` and adds `polycartHistoryTool()`, which finds Keen's tool on the server by name.
- `tests/Feature/PerformanceTest.php` (whole file), `tests/Feature/StatsTest.php` and `tests/Feature/SharingTest.php` (the one query-count case each) set `polycart.audit.enabled` false.
- `tests/Feature/ComposerTest.php`, `tests/Feature/HistoryTest.php`, `tests/Feature/PermissionsTest.php`, `tests/Keen/HistoryTest.php`, `tests/Cortex/CortexTest.php`, `tests/CortexTestCase.php`: rewritten as task 1.1 lists.
- `openapi.json`, `client/openapi.sha256`, `client/src/schema.d.ts`: regenerated with `composer client:generate`. The only change is the history route's "no audit log" 404 message, which is now Keen's (`No audit log is available.`).

### Tests

- `ComposerTest`: the suite packages in `require` are exactly Keen and Keystone at `^3.0`; Cortex `^3.0` is a dev dependency and Keen is not; `suggest` names neither; `dev-main` is `3.0.x-dev`.
- `Feature/HistoryTest`: no `TOOLS` entry is named `list-polycart-history-tool`, yet the server's context offers it (added by Keen); with authorization off, any signed-in user reads the history. With authorization on: a guest is refused (the rule and a 401 on the route); the whole history is 403 without `polycart.audit.view` and 200 with it; one cart's history is 403 for a stranger and 200 for its owner; a soft-deleted cart's history follows `viewAny` (200, then 403 once a `Gate::before` denies `viewAny`).
- `PermissionsTest`: `polycart.audit.view` is defined with a description and granted to `admin` only.
- `Keen/HistoryTest`: the route name resolves to `/polycart/history`; a cart's history is served by the route and by Keen's tool, called with `McpTools::call()` on the instance; a custom line is labelled by its description and a product line `Product #{id}`; with audit off nothing is written, no tool is offered and the route answers 404.
- `CortexTest`: every `TOOLS` name and `list-polycart-history-tool` are in Cortex's tool registry; `Cortex::packages()->for('polycart')` replaces `CortexIntegration::for()`.
- `composer lint:check` and `composer analyse` pass. As instructed, I did not run Pest; the gate runs it.

### Deviations

- None from the standards. `architecture/dependencies` ("optional integrations kept out of require") is broken by requiring Keen, which the spec settles; group 2 adds that row to `standards-feedback.md` (criterion 12).
