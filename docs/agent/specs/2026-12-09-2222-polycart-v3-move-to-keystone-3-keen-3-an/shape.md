# Polycart v3: move to Keystone 3, Keen 3 and Cortex 3 — Shaping Notes

## Scope

Polycart's part of the suite's v3 move (Keystone #21, Keen #15, Cortex #24), released as **v3.0.0**. It changes this package only:

- Composer: `refactor-circus/keystone` `^3.0`; `refactor-circus/keen` `^3.0` moves to `require`; `refactor-circus/cortex` `^3.0` stays in `require-dev`; both `suggest` entries go; `dev-main` aliased to `3.0.x-dev`.
- `PolycartServiceProvider::boot()` drops `registerCortex()` and `loadHistoryRoutes()`.
- `Mcp\Tools\ListPolycartHistoryTool` and its `PolycartServer::TOOLS` entry are deleted.
- The Cart and CartLine providers' audit label hooks use Keen's `AuditHooks` and `Keen::audits()`; the eleven `Auditable` events import Keen's contract.
- Tests: `Server::withoutHistory()`, `CortexIntegration` and the Keystone history 404 case go; history is asserted as Keen serves it.
- CHANGELOG, a new UPGRADE.md, README, `docs/*.md`, `config/polycart.php` banners, `CLAUDE.md` and the Boost skill stop naming the removed Keystone APIs.

## Decisions

- **Keen goes in `require`.** Polycart uses Keen's API: `AuditHooks` labels carts and lines (`src/Domains/Cart/CartServiceProvider.php`, `src/Domains/CartLine/CartLineServiceProvider.php`), and eleven events implement `Auditable` (Cart: `CartsMerging`, `CartsMerged`, `CartConverted`; CartLine: `LineAdded`, `LinesAdded`, `LineUpdated`, `LinesUpdated`, `LineRemoved`, `LinesRemoved`; Sharing: `CartShared`, `CartUnshared`; listed in references.md). Per Keystone's UPGRADE step 6 and Keen's "steps for packages" 1, that needs `refactor-circus/keen ^3.0` in `require`. (Suite direction 2026-12-09, brief.)
- **Own history rule** (superseded by D-002, 2026-12-09). Polycart never called `Package::authorizeHistory()`; it now registers `Keen::authorizeHistory('polycart', …)` with a new `polycart.audit.view` ability for the whole history, the record's `view` policy for one record and `viewAny` for a class-string. Tests load Keen in the base `TestCase` with no runtime guards (D-001).
- **Cortex stays dev-only.** Cortex 3 pulls Polycart from Keystone's `PackageRegistry` on its own (`polycart.cortex.*` keeps working); Cortex's UPGRADE says to remove it from `suggest` and keep it in `require-dev` for `tests/Cortex`.
- **Config keeps its `audit` and `cortex` sections** unchanged; only their banners change (Keen serves the history, Cortex pulls the package). `routes.middleware` and `mcp.web.middleware` are already lists of strings (`['api', 'auth:api']`), and the workbench's `['web']` is a list too: nothing to change.
- **Tool and route names stay.** Keen serves `GET /polycart/history` as `polycart.history.index` and adds `list-polycart-history-tool`: the same names Polycart's API and MCP clients use today.
- **Release v3.0.0**, the whole suite moving major together.

## Context

- **Visuals:** None.
- **References:** see references.md.
- **Product alignment:** Polycart is API plus MCP over the same actions (`docs/agent/product`); history belongs to Keen (CLAUDE.md), which this move makes literal.

## Standards Applied

- architecture/dependencies — which suite packages go in `require` (Keen now, Cortex dev-only); the current text ("optional integrations kept out of require") is the one Standards PR #4 rewrites for the v3 direction.
- architecture/service-providers — the main provider's `boot()` loses two Keystone calls; domain providers keep their `booted()` label hooks.
- architecture/configuration — `audit` and `cortex` sections stay, banners rewritten; `routes.middleware` is a list.
- architecture/public-api — `ListPolycartHistoryTool` (a public class) is deleted; history route and tool names are kept; breaking changes listed in CHANGELOG/UPGRADE.
- testing/test-layers, testing/arch-tests — tests follow the moved APIs; ArchTest keeps passing.
