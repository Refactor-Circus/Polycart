# Decisions

## D-001: Do tests run with Keen's provider, and do the label hooks guard against Keen being absent?
- Choice: The base `TestCase` registers `KeenServiceProvider` (with Keen's migrations) for every suite; tests where query counts matter set `polycart.audit.enabled` to false. No runtime guards: the Cart and CartLine label hooks call Keen directly (`Keen::audits()`, `AuditHooks`), with no `$this->app->bound(Keen::class)` check. The "without Keen's provider" criterion is dropped.
- Rationale: Keen is in `require`, and package discovery always loads its provider in real apps, so a Keen-less boot is not a supported state; the suite does the same in every package.
- Date: 2026-12-09
- Raised by: spec review (cross-package consistency)

## D-002: Does Polycart register its own history rule with Keen?
- Choice: Yes. `PolycartServiceProvider::boot()` calls `Keen::authorizeHistory('polycart', …)`. The whole history needs the new `polycart.audit.view` ability, defined in Keystone's `Abilities` registry through `PolycartAbilities` like Polycart's other abilities; one record's history needs that record's `view` policy, and a class-string subject (a deleted record) needs `viewAny`. Guests are refused; with `polycart.authorization.enabled` off every signed-in user may read it (the same shape as Cortex's rule, and Impex's and Roster's).
- Rationale: Every suite package guards its history with its own permission instead of falling to Keen's default (`keen.entries.view` or `viewAuditLog`).
- Date: 2026-12-09
- Raised by: spec review (cross-package consistency)

## D-003: Cortex 3 now namespaces pulled package tools as `{key}__{tool}` (Cortex D-014); what changes here?
- Choice: Cortex tests and docs use the namespaced names; the package's own tool names are unchanged.
- Rationale: user chose namespacing in Cortex to end 8 cross-package name collisions
- Date: 2026-12-09
- Raised by: Cortex rework (D-014)
