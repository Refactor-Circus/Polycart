# References

- **Keystone 3.0** worktree `/Users/jay/Projects/packages/Keystone--2026-12-09-1718-keystone-v3-keep-only-generic-helpers` (PR #21): `UPGRADE.md` table and steps 1–9; CHANGELOG "Unreleased".
- **Keen 3.0** worktree `/Users/jay/Projects/packages/Keen--2026-12-09-1728-keen-v3-own-audit-and-serve-every-packag` (PR #15): `UPGRADE.md` "What moved" and "Steps for packages"; `src/Keen.php` (`audits()` needs Keen's `AuditTrail` binding, so it is only callable once `KeenServiceProvider` is registered).
- **Cortex 3.0** worktree `/Users/jay/Projects/packages/Cortex--2026-12-09-1729-cortex-v3-pull-suite-packages-audit-thro` (PR #24): `UPGRADE.md` "Suite packages" table (`CortexIntegration::for()` → `Cortex::packages()->for()`, `withoutHistory()` in CortexTest, Keen's history tool name). Cortex 3 requires Keen and writes audit entries for agent runs and tool calls.
- **Affected files in Polycart** (grep from the brief, 2026-12-09):
  - `src/PolycartServiceProvider.php` (`registerCortex()`, `loadHistoryRoutes()`)
  - `src/Mcp/Tools/ListPolycartHistoryTool.php`, `src/Mcp/PolycartServer.php` (TOOLS entry)
  - `src/Domains/Cart/CartServiceProvider.php`, `src/Domains/CartLine/CartLineServiceProvider.php` (`AuditHooks`, `->audits()`)
  - `Auditable` events: `src/Domains/Cart/Events/{CartsMerging,CartsMerged,CartConverted}ActionEvent.php`, `src/Domains/CartLine/Events/{LineAdded,LinesAdded,LineUpdated,LinesUpdated,LineRemoved,LinesRemoved}ActionEvent.php`, `src/Domains/Sharing/Events/{CartShared,CartUnshared}ActionEvent.php`
  - Tests: `tests/Cortex/CortexTest.php` (`withoutHistory`, `CortexIntegration`), `tests/Feature/HistoryTest.php` (Keystone history route and 404 message), `tests/Keen/HistoryTest.php` (`ListPolycartHistoryTool`), `tests/Feature/ComposerTest.php` (keystone-only `require`, `^2.1` constraints), `tests/Feature/ServiceProviderTest.php` (`ConfigShape`, still valid), `tests/CortexTestCase.php`, `tests/KeenTestCase.php`
  - Docs: `README.md` (history, MCP tool list, Keystone section), `docs/sources-and-history.md` (Keystone `Auditable`/`AuditHooks`), `docs/cortex.md` (`CortexIntegration`, "Cortex is optional ... registers itself"), `docs/roles-and-permissions.md` (whole-history rule), `config/polycart.php` (audit/cortex banners), `resources/boost/skills/polycart-development/SKILL.md` §8–9, `CLAUDE.md` (Keystone helpers for Cortex and history, `ListPolycartHistoryTool`), `CHANGELOG.md`.
  - `workbench/app/Providers/WorkbenchServiceProvider.php` sets `polycart.routes.middleware` to `['web']`: already a list, unchanged.
- **Previous spec** `docs/agent/specs/2026-11-23-0943-polycart-v2-api-and-mcp-only`: the format and the ComposerTest/DocsTest conventions.
