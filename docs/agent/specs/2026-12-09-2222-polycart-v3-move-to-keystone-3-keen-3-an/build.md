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

## Group 2

Docs, config banners, Boost skill, CHANGELOG and UPGRADE (criteria 9-13).

### Files

- `config/polycart.php`: the `audit` banner says Keen, installed with Polycart, records the changes and serves `GET /polycart/history` and `list-polycart-history-tool`, guests refused, the whole history behind `polycart.audit.view` and one cart's behind `view`, `keen.history` for turning them off, and audit off means no entries, a 404 and no tool. The `cortex` banner says Cortex pulls the package itself and reads the section, false opts out; it also documents `server`. The `authorization` banner lists `polycart.audit.view`. Keys and values unchanged.
- `README.md`: Installation says Keen is installed with Polycart and `migrate` runs its migrations; the Permissions table lists `polycart.audit.view`; the `/history` row, the MCP tool list and "Sources and history" say Keen serves the history and who may read it; "Cortex" says Cortex pulls Polycart from the package registry and names `POLYCART_CORTEX_ENABLED=false`; the package layout drops Keystone's Cortex integration, the history tool and `AuditTrail`, and names Keen's `Auditable`, `AuditHooks` and `Keen::authorizeHistory()`.
- `docs/cortex.md`: Cortex pulls Polycart from the registry (no "Cortex is optional"/lazy registration from Polycart); Sources names Cortex instead of Keystone's integration; collisions are left in place by Cortex.
- `docs/sources-and-history.md`: Keen installed with Polycart; Keen's `Auditable` and `AuditHooks` with the labels; "Reading history" gives Polycart's rule (guest, `view`/`viewAny`, `polycart.audit.view`, authorization off) and `keen.history`; a short "Upgrading from 2.x" section pointing to `UPGRADE.md`.
- `docs/roles-and-permissions.md`: the History row (served by Keen; one cart's `view`, deleted cart's `viewAny`, whole history `polycart.audit.view`) and `polycart.audit.view` in the Polycart abilities table, with a note that the history rule, not a policy, asks it.
- `docs/adding-lines.md`: the history bullet says Keen is installed with Polycart.
- `CLAUDE.md` (a symlink to `AGENTS.md`, so the edits are in `AGENTS.md`): base helpers no longer include Cortex or the history route; Keystone class list drops `Cortex\CortexIntegration` and adds `Authorization\Abilities`/`Contracts\Permissions`; the history bullet names Keen's `Auditable`/`AuditHooks`, `Keen::audits()`, Keen serving the route and tool, the history rule (D-002), and the test setup (D-001); cross-domain code drops `ListPolycartHistoryTool` and adds `PolycartAbilities`.
- `resources/boost/skills/polycart-development/SKILL.md`: `polycart.audit.view` with the abilities; Keen installed with Polycart and serving the history tool and route; Keen namespaces; who may read history; Cortex pulls Polycart and `POLYCART_CORTEX_ENABLED=false` opts out.
- `CHANGELOG.md`: "Unreleased" says "To be released as v3.0.0" with Breaking (Keystone/Keen `^3.0`, Keen required, `ListPolycartHistoryTool` removed, `polycart.audit.view` for the whole history, `routes.middleware` a list, Keen audit namespaces, Cortex dev-only) and Changed (history served by Keen, Cortex registration automatic, docs, branch alias).
- `UPGRADE.md` (new): "Upgrading to 3.0 from 2.x" with the Keystone/Keen 3 requirement, Keen's migrations, history served by Keen (same route and tool names, `ListPolycartHistoryTool` removed, `keen.history`), `polycart.audit.view` (grant it; with Guardian `guardian:sync-permissions`) and one cart's `view` policy, automatic Cortex registration (`POLYCART_CORTEX_ENABLED=false`), `routes.middleware` as a list of strings, and the Keen audit namespaces.
- `docs/agent/standards-feedback.md`: the `architecture/dependencies` row for Keen in `require` (suite decision 2026-12-09, D-001, Standards PR #4).
- `tests/Feature/DocsTest.php`: new cases below.

### Tests

- `DocsTest`: none of `registerCortex`, `loadHistoryRoutes`, `CortexIntegration`, `Keystone\Audit`, `ListPolycartHistoryTool`, `withoutHistory` appears in `packageDocs()`, and `src/Mcp/Tools/ListPolycartHistoryTool.php` does not exist (criteria 3, 11); README, `docs/cortex.md`, `docs/sources-and-history.md`, `docs/roles-and-permissions.md`, the Boost skill and `AGENTS.md` say Keen is installed with Polycart, Cortex pulls Polycart, Keen's namespaces and `polycart.audit.view` (criterion 11); the `audit` and `cortex` config banners (criterion 9); the CHANGELOG "Unreleased" section (criterion 10); `UPGRADE.md` covers each item of criterion 10; exactly one `architecture/dependencies` row for Keen citing 2026-12-09 and Standards PR #4 (criterion 12).
- `ServiceProviderTest`'s `ConfigShape` case is unchanged.
- I ran only `tests/Feature/DocsTest.php` and `tests/Feature/ServiceProviderTest.php` (50 passed) and Pint on the two changed PHP files (passed); the gate runs the full suite.

### Deviations

- `AGENTS.md` is not in the group's file list, but `CLAUDE.md` is a symlink to it, so editing `CLAUDE.md` changes `AGENTS.md`.
- No standard deviations beyond the logged `architecture/dependencies` row.

## Rework round 1

### Fixes

- `tests/Feature/Mcp/OutputSchemaTest.php` (blocker, stale test): expects 19 structured tools, not 20, now that `ListPolycartHistoryTool` is out of `PolycartServer::TOOLS` (criterion 3). Keen's `list-polycart-history-tool` is not in `TOOLS`, so it is not counted here.
- `dist/atrium/build.json` (blocker, `AtriumModuleTest` hash mismatch): this job caused the failure; it did not exist before. `build.json` hashes `../client/src` as a build input, and regenerating the client (spec "Risks": the OpenAPI staleness test) changed `client/src/schema.d.ts` (the history 404 message is now Keen's "No audit log is available."). `atrium/` and `dist/atrium/` match `origin/main` byte for byte, so the stale input is the client alone. Rebuilt with the pinned pnpm (`npx pnpm@10.18.0 install --frozen-lockfile` and `build` in `atrium/`; pnpm is not installed globally here). The change is types only, so `atrium.js`, `atrium.css` and the chunks are unchanged and only `build.json`'s `hash` moved, which keeps the `ui` workflow's byte-for-byte check passing.

### Tests

- `composer test:unit`: 328 passed (1449 assertions).
