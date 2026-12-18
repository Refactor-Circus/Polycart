# Keen 4 history and lock refresh

## Goal
Polycart runs on Keen 4.0 and keeps serving its history on its own API and MCP server, switchable per surface, with a refreshed local lock.

## Acceptance criteria
1. `composer.json` requires `refactor-circus/keen` `^4.0`; the refreshed lock installs Keen 4 and a `laravel/framework` satisfying `^13.46`.
2. `config/polycart.php` has `keen.history.routes` and `keen.history.mcp`, both `true` by default and coerced from `POLYCART_KEEN_HISTORY_ROUTES` / `POLYCART_KEEN_HISTORY_MCP`.
3. With the routes flag on, `polycart.history.index` is registered at `polycart/history` inside Polycart's API group (its `auth:api` middleware applies) and a guest is refused.
4. With the routes flag off at boot, no `polycart.history.index` route is registered; other Polycart routes still are.
5. `PolycartServer::createContext()` offers `list-polycart-history-tool` while the MCP flag is the boolean `true` and Polycart audits, exactly once however often the context is built; any other flag value, or auditing off, offers none.
6. Existing history authorization (guest refused, `polycart.audit.view`, cart `view`/`viewAny`) is unchanged.
7. Cortex offers every declared tool and no longer the history tool.
8. The test base refuses stray HTTP requests (`Http::preventStrayRequests()`).
9. Docs (README, docs/, UPGRADE.md, CHANGELOG.md, boost skill) describe Polycart serving its own history and the new flags.

## Design
- Config: `keen.history.{routes,mcp}` under the Audit banner.
- `PolycartServiceProvider::boot()`: `$this->loadApiRoutesFrom(static fn () => Keen::historyRoutes('polycart'))`.
- `PolycartServer::createContext()`: `$this->tools = [...self::TOOLS, ...Keen::historyTools('polycart')]`; `$tools` widened to `class-string<Tool>|Tool`.
- Tests: `HistoryTest` gains surface/flag cases; new `HistoryOffTestCase` mode for boot-time flags; `CortexTest` and `ComposerTest` updated.

## Out of scope
- Cortex picking up context-only tools (Cortex/Keystone concern).
- Release numbering / branch alias.
- Publishing or pushing; committed `composer.json` cannot resolve from VCS until Cortex releases a Keen 4 compatible version.

## Risks and open questions
- Cortex 3.2 requires `keen ^3.0`; locally solved by an inline alias in the gitignored `composer.local.json`. CI on the committed manifest needs a Cortex release accepting `keen ^4`.
