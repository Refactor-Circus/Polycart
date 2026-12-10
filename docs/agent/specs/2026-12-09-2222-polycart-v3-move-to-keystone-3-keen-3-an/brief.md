Risk: high

## What changed
- Dependencies: `composer.json` now requires Keystone `^3.0` and Keen `^3.0` (Keen is no longer optional), Cortex `^3.0` is dev only, and the branch alias is `3.0.x-dev`.
- History: Keen now serves `GET /polycart/history` and `list-polycart-history-tool`. Polycart's own `ListPolycartHistoryTool`, `registerCortex()` and `loadHistoryRoutes()` are gone. The eleven `Auditable` events import `RefactorCircus\Keen\Audit\…`.
- Authorization: `PolycartServiceProvider::boot()` registers `Keen::authorizeHistory('polycart', …)`. `PolycartAbilities` gains `polycart.audit.view`, granted to admin.
- Label hooks: the cart and cart-line providers call Keen directly, guarded by `Keen::audits()`.
- Config, docs and tests: banners in `config/polycart.php` are updated. `CHANGELOG.md`, `UPGRADE.md`, the README, `docs/*`, the Boost skill and `AGENTS.md` are updated. `KeenTestCase` is folded into `TestCase`. New `DocsTest`, `ComposerTest`, `HistoryTest` and `PermissionsTest` cases were added.

## Why
Ticket #16: release Polycart as v3.0.0 with the rest of the suite. Keen serves history, Cortex pulls Polycart on its own, and Polycart uses Keen's audit API.
- D-001: Keen is always loaded, with no runtime guard. Every suite registers Keen in `TestCase`, and query-count tests turn auditing off.
- D-002: Polycart registers its own history rule. The whole history needs `polycart.audit.view`, one record needs its `view` policy, and a class-string subject needs `viewAny`.

## Look at
- `src/PolycartServiceProvider.php:87`: the history authorization closure. It decides who can read the audit log.
- `composer.json`: the new hard Keen requirement and the Cortex dev-only move. It departs from the `architecture/dependencies` standard, logged in `docs/agent/standards-feedback.md`.
- `src/Support/Authorization/PolycartAbilities.php`: the new `polycart.audit.view` ability, which breaks existing whole-history readers until it is granted.
- `src/Domains/Cart/CartServiceProvider.php` and `src/Domains/CartLine/CartLineServiceProvider.php`: label hooks now call Keen directly.
- `UPGRADE.md`: the migration steps for consumers.

## Tested
The round 2 gate passed: PHPStan 0 errors, Pint clean, type coverage 100%, Pest 328 passed. Criteria map to tests as follows.
- 1: `ComposerTest`.
- 2 and 11: `DocsTest`, which asserts the removed names are absent.
- 3: `HistoryTest` (no tool of its own, Keen's tool offered).
- 4 and 5: `tests/Keen/HistoryTest.php` (route, tool, audit-off case, labels).
- 6: `TestCase`, `PerformanceTest`, `StatsTest` and `SharingTest`.
- 7: `tests/Cortex/CortexTest.php`.
- 8: `HistoryTest` authorization cases and `PermissionsTest`.
- 9, 10 and 12: `DocsTest`.
- 13: `composer test`.

## Risks
- The build runs against unmerged Keystone #21, Keen #15 and Cortex #24 through local path repositories. API drift before those merge needs a follow-up.
- This is a breaking release. Hosts now get Keen's API, MCP server and migrations. Whole-history reads return 403 until `polycart.audit.view` is granted (with Guardian, run `guardian:sync-permissions`). One cart's history now follows the cart's `view` policy.
- Requiring Keen goes against the dependencies standard. The exception is logged.
- `openapi.json` and `client/` were regenerated, and `dist/atrium/build.json` changed.
- No findings are left open (nits: 0).
