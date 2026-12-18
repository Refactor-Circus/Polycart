# References

| Location | Relevance | Pattern borrowed |
| --- | --- | --- |
| Keen worktree `UPGRADE.md` "Steps for packages" | The adoption contract | Config flags with `filter_var`, `Keen::historyRoutes()` in the API group, `createContext()` spreading `TOOLS` + `Keen::historyTools()` |
| Keen worktree `src/Keen.php` (`servesHistory`, `historyRoutes`, `historyTools`) | Strict-boolean flag semantics | Tests for non-boolean values (`'true'`, `1`, `null`) |
| `tests/RenamedTablesTestCase.php` + `tests/Modes/RenamedTables` | Config set before boot | `HistoryOffTestCase` + `tests/Modes/HistoryOff` |
| Keystone `Support/ServiceProvider::loadApiRoutesFrom()` | Accepts a closure | Register the history route from the package provider |
