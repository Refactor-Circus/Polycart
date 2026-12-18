# Verification: Keen 4 history and lock refresh

Date: 2026-12-18 · Result: PASS

| Check | Result | Detail |
| --- | --- | --- |
| Criterion 1: Keen ^4.0, refreshed lock | pass | tests/Feature/ComposerTest.php "it requires Keystone and Keen and no other suite package"; composer.local.lock: keen 4.0.0 (Keen worktree), keystone 3.0.4 (Keystone worktree), laravel/framework v13.48.0 |
| Criterion 2: config flags | pass | config/polycart.php `keen.history.routes` / `.mcp` (filter_var, default true) |
| Criterion 3: route in the API group, guest refused | pass | tests/Feature/HistoryTest.php "it registers its history route inside its own API group", "it refuses a guest the history route" |
| Criterion 4: routes flag off | pass | tests/Modes/HistoryOff/HistoryOffTest.php "it registers no history route while polycart.keen.history.routes is off" |
| Criterion 5: MCP tool strictly flagged, added once | pass | tests/Feature/HistoryTest.php "it offers Keen's history tool on the server while Polycart audits", "it adds the history tool once however often the context is built", "it offers no history tool while polycart.keen.history.mcp is off" (false, 'true', 1, null), "it offers no history tool while Polycart does not audit"; tests/Modes/HistoryOff "it offers no history tool ..." |
| Criterion 6: authorization unchanged | pass | tests/Feature/HistoryTest.php "with authorization on" block (5 tests) |
| Criterion 7: Cortex tool list | pass | tests/Cortex/CortexTest.php "it offers every cart tool to Cortex agents" |
| Criterion 8: stray HTTP refused | pass | tests/TestCase.php setUp `Http::preventStrayRequests()` (every suite extends it) |
| Criterion 9: docs | pass | tests/Feature/DocsTest.php green; README, docs/*, UPGRADE.md "Upgrading to 4.0 from 3.x", CHANGELOG Unreleased |
| Tasks | pass | all boxes ticked |
| Full gate | pass | `composer test` exit 0 (PHPStan, Pint, type coverage 100%, 339 tests) |
| Standards drift | pass | `vendor/bin/ringside check` exit 0 |

## Notes
- Local install only: the committed manifest needs a Cortex release that accepts `keen ^4` before it resolves from VCS.
