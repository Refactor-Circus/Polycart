# Spec review (fallback mode, one pass)

Critiqued by the spec writer through three lenses, one after another.

## Scope

- Criterion 11 was conditional on Standards PR #4 not being merged; made unconditional (a feedback row is harmless and records the decision either way).
- Confirmed nothing outside the brief crept in: no history rule, no config key changes, `Mcp\Request` left alone (out of scope, criterion 7 guards it), no release.

## Risk

- `Keen::audits()` resolves Keen's `AuditTrail`, which only Keen's provider binds; the Feature suite (and a host with discovery off) does not register it. Design now guards the label hooks with `$this->app->bound(Keen::class)`, and criterion 6 tests that path.
- Cortex 3 requires Keen and writes audit entries for agent runs; `CortexTestCase` must register Keen's provider and migrations (Design, Tests).
- Added the OpenAPI/client staleness risk: Keystone's history controller may be in `openapi.json`.

## Testability

- Criterion 2 forbade the old names everywhere in `tests/`, which clashed with the DocsTest absence checks; scoped it to exclude them.
- Criterion 3 checked a deleted class by name; changed to the `TOOLS` tool-name check plus a file-absence check in DocsTest, so no test names the removed class.
- Every criterion now maps to a test or to a doc/file check in tasks.md.

No architectural questions for the user.

Note (2026-12-09): the `bound()` guard and the Keen-less criterion above were replaced by D-001 (Keen loaded in the base TestCase, no runtime guards), and the history rule was added by D-002; see decisions.md and the spec Addendum.
