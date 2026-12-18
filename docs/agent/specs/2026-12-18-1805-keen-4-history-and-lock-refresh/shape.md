# Keen 4 history and lock refresh — Shaping Notes

## Scope

Adopt Keen 4.0 in Polycart and refresh the local lock. Keen 4 stops adding a history route and MCP tool to other packages, so Polycart serves its own: `Keen::historyRoutes('polycart')` inside its API group and `Keen::historyTools('polycart')` in `PolycartServer::createContext()`, behind strict `polycart.keen.history.routes` / `.mcp` flags. Fix tests that expected the injected history, and guard the suite against stray HTTP calls. The refreshed lock moves `laravel/framework` off 13.39 onto a release that satisfies `^13.46`.

## Decisions

Decided during build, pending owner review:

- **No backwards compatibility** (owner instruction): require `refactor-circus/keen` `^4.0` only; no `^3 || ^4` bridge.
- **Both flags default on.** Polycart's API and MCP surfaces sit behind `auth:api`, so history stays served by default, as it was under Keen 3.
- **Route registered from the package provider** with `loadApiRoutesFrom(fn () => Keen::historyRoutes('polycart'))` rather than a domain's routes file: history spans every domain, and the closure still gets the package prefix, middleware and `polycart.` name prefix.
- **Cortex no longer offers the history tool.** Cortex pulls `PolycartServer::TOOLS`; the history tool is added only in the server's context. The Cortex test now asserts it is absent; docs drop it from the `cortex.tools` example.
- **No `redact()` to replace:** Polycart never called `AuditHooks::redact()`.
- **No McpHooks use** in Polycart.
- **Branch alias stays `3.0.x-dev`**; the release that ships this is a major (Keen 4 is breaking) and its number is the owner's call.
- **Local linking** uses a gitignored `composer.local.json` that path-links the Keen 4 worktree (version `4.0.0`, inline-aliased `as 3.1.99` so Cortex 3.2, which still requires `keen ^3.0`, resolves) and the Keystone `mcp-schemas-accept-json-objects` worktree (`3.0.4`).

## Context

- Keen 4 README / UPGRADE.md "Upgrading to 4.0" (worktree `Keen--2026-12-18-1750-history-is-opt-in-per-package`).
- Existing `tests/Modes/RenamedTables` pattern reused for a boot-time "history off" mode.
- No UI surface; no visuals.

## Standards

- architecture/configuration — new `keen.history.*` config keys with env coercion and banner docs.
- architecture/dependencies — dependency bump of a suite package (`keen ^4.0`).
- http/routes — the history route lives in the package's own API group.
- testing/test-layers — feature tests for both surfaces, mode test for boot-time config.
