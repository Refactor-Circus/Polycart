# Tasks: Keen 4 history and lock refresh

## Group 1: Keen 4 adoption
depends on: none
files: composer.json, config/polycart.php, src/PolycartServiceProvider.php, src/Mcp/PolycartServer.php, tests/TestCase.php, tests/Pest.php, tests/HistoryOffTestCase.php, tests/Modes/HistoryOff/HistoryOffTest.php, tests/Feature/HistoryTest.php, tests/Feature/ComposerTest.php, tests/Cortex/CortexTest.php
criteria: 1, 2, 3, 4, 5, 6, 7, 8

- [x] 1.1 Write tests for the history route/tool flags, the history-off mode, Cortex's tool list, the Keen requirement and the HTTP guard
- [x] 1.2 Require Keen ^4.0, refresh the local lock, add the config flags, register the route and the MCP tool
- [x] 1.3 Run composer test:unit; all green

## Group 2: Docs
depends on: 1
files: README.md, docs/sources-and-history.md, docs/cortex.md, docs/roles-and-permissions.md, resources/boost/skills/polycart-development/SKILL.md, UPGRADE.md, CHANGELOG.md
criteria: 9

- [x] 2.1 Check DocsTest's assertions still hold for the changed wording
- [x] 2.2 Update docs, upgrade guide and changelog
- [x] 2.3 Run composer test:unit; all green
