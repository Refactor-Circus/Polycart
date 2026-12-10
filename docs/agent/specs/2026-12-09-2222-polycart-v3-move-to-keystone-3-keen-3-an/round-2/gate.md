VERDICT: PASS

# Gate, round 2

- `composer test`: PHPStan 0 errors, Pint passed, type coverage 100.0%, Pest 328 passed (1449 assertions).
- `composer lint:check`: Pint passed.
- `composer exec ringside check`: check passed.

## Acceptance criteria

1. tests/Feature/ComposerTest.php: "requires Keystone and Keen and no other suite package", "suggests neither Keen nor Cortex", "aliases dev-main to 3.0.x-dev", "requires Passport ... and Keystone 3", "builds against Cortex 3 ...".
2. tests/Feature/DocsTest.php "names none of the Keystone 2 history and Cortex helpers in the docs"; event imports swapped in the eleven events (diff); the suite passes with PHPStan.
3. tests/Feature/HistoryTest.php "declares no history tool of its own", "offers Keen's history tool on the server while Polycart audits"; src/Mcp/Tools/ListPolycartHistoryTool.php deleted.
4. tests/Keen/HistoryTest.php "serves the history route inside the JSON API", "serves a cart's history from Keen's history route and tool", "keeps Polycart out of the audit log while polycart.audit.enabled is off".
5. tests/Keen/HistoryTest.php "names a line in its entries ..."; CartServiceProvider / CartLineServiceProvider call Keen directly.
6. tests/TestCase.php registers KeenServiceProvider; tests/KeenTestCase.php removed; PerformanceTest, StatsTest, SharingTest changed.
7. tests/Cortex/CortexTest.php (server registration, tools, tags, config filter, "lets an agent run a cart tool, recording cortex as the source").
8. tests/Feature/HistoryTest.php authorization cases (guest, polycart.audit.view, cart view, viewAny, authorization off); tests/Feature/PermissionsTest.php "defines polycart.audit.view ...".
9. tests/Feature/DocsTest.php "says in the config banners that Keen serves the history and Cortex pulls the package".
10. tests/Feature/DocsTest.php "has an Unreleased CHANGELOG section for v3.0.0", "has an UPGRADE guide from 2.x to 3.0".
11. tests/Feature/DocsTest.php "names none of the Keystone 2 history and Cortex helpers in the docs", "says Keen is installed with Polycart ...".
12. tests/Feature/DocsTest.php "logs requiring Keen against the dependencies standard".
13. `composer test` passed (above).
