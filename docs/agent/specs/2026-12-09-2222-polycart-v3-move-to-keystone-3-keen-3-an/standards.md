# Standards for Polycart v3: move to Keystone 3, Keen 3 and Cortex 3

| Standard | File | Source | Why it applies |
| --- | --- | --- | --- |
| architecture/dependencies | vendor/refactor-circus/standards/standards/architecture/dependencies.md | refactor-circus/standards@dev-main | Keen moves to `require` (Polycart uses its audit API), Cortex stays dev-only, suite `suggest` entries go; current text predates the v3 direction (Standards PR #4), hence criterion 11 |
| architecture/service-providers | vendor/refactor-circus/standards/standards/architecture/service-providers.md | refactor-circus/standards@dev-main | Main provider's `boot()` drops `registerCortex()`/`loadHistoryRoutes()`; domain providers keep `booted()` label hooks |
| architecture/configuration | vendor/refactor-circus/standards/standards/architecture/configuration.md | refactor-circus/standards@dev-main | `audit`/`cortex` sections kept with rewritten banners; middleware stays a list |
| architecture/public-api | vendor/refactor-circus/standards/standards/architecture/public-api.md | refactor-circus/standards@dev-main | `ListPolycartHistoryTool` removed; route and tool names kept; breaking changes in CHANGELOG and UPGRADE |
| testing/test-layers | vendor/refactor-circus/standards/standards/testing/test-layers.md | refactor-circus/standards@dev-main | History and Cortex wiring tested in their own suites; Composer and docs promises tested in Feature |
| testing/arch-tests | vendor/refactor-circus/standards/standards/testing/arch-tests.md | refactor-circus/standards@dev-main | ArchTest (Keystone `Testing\Arch` rules) must keep passing on Keystone 3 |
