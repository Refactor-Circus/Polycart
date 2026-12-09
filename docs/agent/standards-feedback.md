# Standards Feedback

Every time work has to break a standard, add a row. `/ring-master-discover-standards` reads this log, so changes to the shared standards are based on evidence.

| Date | Spec | Standard | Deviation | Why |
| --- | --- | --- | --- | --- |
| 2026-12-04 | (none: suite upgrade to Atrium 2.1) | architecture/dependencies | `laravel/passport` is a hard `require`, and the JSON API (`['api', 'auth:api']`) and MCP route (`['auth:api']`) default to its guard, against "an optional integration is never in require" | User decision 2026-12-04: Passport by default with Atrium 2.1. Atrium 2.1 signs its page and API in with Passport's `laravel_token` cookie, so the module's calls to Polycart's API authenticate only behind `auth:api`; the guard cannot sit behind `class_exists()` as a route-middleware default |
| 2026-12-07 | (none: suite config pattern) | architecture/configuration | `polycart.routes.enabled` and `polycart.mcp.web.enabled` default to `true` (and `authorization.enabled`, `audit.enabled`, `cortex.enabled`), against "optional behaviour is an opt-in flag that defaults to false" | User decision 2026-12-07: every package's API and web MCP on by default behind `auth:api`, authorization on, local MCP only under `APP_ENV=local`, one shared config shape across the suite (checked by Keystone's `ConfigShape`) |
