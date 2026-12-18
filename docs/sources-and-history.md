# Sources and history

Polycart keeps two kinds of record about a cart:

- **`source`** on the cart: the surface it was created through, or last converted through.
- **Its history**, kept by [refactor-circus/keen](https://github.com/Refactor-Circus/Keen), the audit log every Refactor Circus package shares: one entry per change, with who made it, through which surface, what changed and why. Polycart keeps no history of its own; Keen is installed with Polycart, and keeps and serves it.

This guide covers:

- [Sources](#sources)
- [Setting the source](#setting-the-source)
- [History](#history)
- [What gets recorded](#what-gets-recorded)
- [Where a cart came from](#where-a-cart-came-from)
- [Recording your own events](#recording-your-own-events)
- [Reading history](#reading-history)
- [In a front end](#in-a-front-end)
- [Upgrading from 2.x](#upgrading-from-2x)
- [Upgrading from the activity log](#upgrading-from-the-activity-log)

## Sources

A cart's `source` is the surface it was created through, as refactor-circus/keystone's `Surface` names it, the same name the audit log records with every entry:

| Source | When |
| --- | --- |
| `web` | The JSON API (any `polycart.*` route) from a browser Passport signed in with its `CreateFreshApiToken` cookie, Atrium among them |
| `api` | The JSON API with a Passport access token, or with no one signed in |
| `mcp` | The MCP server |
| `cortex` | A Cortex agent calling a cart tool. See [Cortex](cortex.md). |
| `cli` | A console command or queued job, outside any of the above |
| `code` | Anything else |

A source is stored as a plain string, so you can name your own (`web`, `import`, `pos`). A cart converted in place, or copied by a conversion, takes the source of the conversion.

## Setting the source

**Around a block of code**, with `Polycart::usingSource()`, a shortcut for Keystone's `Surface::using()`:

```php
use RefactorCircus\Polycart\Facades\Polycart;

Polycart::usingSource('import', function () use ($rows) {
    foreach ($rows as $row) {
        Polycart::create('cart', $row['customer'])->add(Product::find($row['id']), $row['qty']);
    }
});
```

The surface is restored afterwards, even when the callback throws, and blocks can be nested. Audit entries recorded inside the block carry the same surface.

**On your own routes**, name the surface for a route-name prefix once, from a service provider:

```php
use RefactorCircus\Keystone\Support\Surface;

app(Surface::class)->route('checkout.', 'web');
```

API and MCP callers cannot choose a source; it always names the surface they used.

## History

Keen records every change made through Polycart's actions as an entry with source `polycart`, while `polycart.audit.enabled` is on (the default; `POLYCART_AUDIT_ENABLED`):

| Field | Meaning |
| --- | --- |
| `action` | What happened, as `noun.verb`: `line.added`, `cart.transitioned`, `carts.merged` |
| `subject` | The cart the entry is about, labelled with its `label` or id |
| `actor` | The signed-in user, when there is one |
| `surface` | `web`, `api`, `mcp`, `cortex`, `cli`, `code` or yours |
| `changes` | The cart's fields that changed, as `[old, new]` |
| `context` | Details of the change, such as the line and quantity |

Entries are append-only and hash-chained; see Keen's README for retention, verification and authorization.

## What gets recorded

Every action Polycart takes announces itself through its action events, and Keen records the finished ones. Reads (`*Listed`, `*Shown`) are not recorded.

| Action | When | Subject | Context |
| --- | --- | --- | --- |
| `cart.created` | A cart is created | the cart | |
| `cart.updated` | The label or meta changes | the cart | |
| `cart.deleted` | The cart is deleted | the cart | |
| `cart.cleared` | Every line is removed at once | the cart | |
| `cart.transitioned` | The status moves | the cart | `from`, `to` |
| `cart.converted` | The cart is retyped in place, or copied into another type | the converted cart (the copy, or the retyped cart) | `from`, `to`, `copy`, and on a copy `converted_from` (the original's id) |
| `carts.merged` | Another cart's lines were merged into this one | the cart merged into | `merged_from` (the merged cart's id) |
| `line.added` / `lines.added` | Lines are added | the cart | `line`, `purchasable_type`, `purchasable_id`, `quantity`, `merged` / `lines` |
| `line.updated` / `lines.updated` | A line's quantity or price changes | the cart | `line`, `quantity`, `unit_price` |
| `line.removed` / `lines.removed` | Lines are removed | the cart | `line` / `lines` |
| `cart.shared` | A member is added, or their role changes | the cart | `member_type`, `member_id`, `role` |
| `cart.unshared` | A member is removed | the cart | `member_type`, `member_id` |
| `visibility.changed` | Visibility changes | the cart | `from`, `to` |

The line, sharing, merge and conversion events implement Keen's `RefactorCircus\Keen\Audit\Contracts\Auditable` to name the cart as their subject. Carts and lines are labelled through Keen's `RefactorCircus\Keen\Audit\AuditHooks`: a cart by its `label` (or id), a custom line by its `meta.description` (or id), any other line as `{Purchasable} #{id}`. The labels are registered only while Polycart audits (`Keen::audits('polycart')`).

## Where a cart came from

A cart's history answers where it came from. A cart that received another's lines has a `carts.merged` entry naming the merged cart in `merged_from`; a copy made by a conversion has a `cart.converted` entry naming the original in `converted_from`. Follow the id to read the other cart's own history. Histories are no longer copied from cart to cart.

## Recording your own events

Record your application's own events with Keen's facade. They are stored with source `app`:

```php
use RefactorCircus\Keen\Facades\Keen;

Keen::record('cart.exported')->source('polycart')->on($cart)->with(['reference' => $salesOrder->number])->save();
```

## Reading history

Polycart serves its history through Keen on its own surfaces: its routes file calls `Keen::historyRoutes('polycart')` and its MCP server adds `Keen::historyTools('polycart')` when it builds a context. Each surface has its own flag, read strictly (only the boolean `true` serves):

| Surface | Read |
| --- | --- |
| JSON API | `GET /polycart/history?subject_type=...&subject_id=...` (named `polycart.history.index`, behind `polycart.routes.middleware`), filterable by `action`, cursor paginated, while `polycart.keen.history.routes` is on |
| MCP | `list-polycart-history-tool` on Polycart's MCP server, with the same arguments, while `polycart.keen.history.mcp` is on |
| Keen | Its own API and MCP tools, across every package |

`subject_type` is the cart's morph class (`$cart->getMorphClass()`). Polycart decides who reads it, with the rule it registers through `Keen::authorizeHistory('polycart', ...)`:

- A guest is refused.
- One cart's history needs `view` on that cart (its policy); a deleted cart's, `viewAny` on the cart model.
- Polycart's whole history needs the `polycart.audit.view` ability (granted to `admin`; see [Roles and permissions](roles-and-permissions.md#polycart-abilities)).
- With `polycart.authorization.enabled` off, every signed-in user may read it.

Both flags are on by default (`POLYCART_KEEN_HISTORY_ROUTES`, `POLYCART_KEEN_HISTORY_MCP`). With `polycart.audit.enabled` off, the route answers 404 and the tool is not offered. Keen's `keen.history.enabled` turns history off for every package. Re-run `php artisan route:cache` after changing the routes flag.

Carts can still be listed by source: `CartModel::query()->fromSource('mcp')`, `GET /polycart/carts?source=mcp`, or `list-carts {source}`.

## In a front end

Polycart ships no PHP UI. A front end, such as Atrium v2 with Polycart's Atrium module, shows a cart's `source` from the cart payload and its history from `GET /polycart/history?subject_type=...&subject_id=...`, through the OpenAPI document and the TypeScript client (see the README's "OpenAPI and the TypeScript client"). That needs `polycart.routes.enabled` on, behind your auth middleware, and the history route answers only while Polycart audits.

## Upgrading from 2.x

Polycart 2.x served the history route and tool itself, through Keystone. In 3.0 Keen serves them under the same path, route name and tool name, and Polycart's own history tool class is gone. The whole history now needs `polycart.audit.view`. See [UPGRADE.md](../UPGRADE.md).

## Upgrading from the activity log

Polycart used to keep its own activity log. It is replaced by Keen:

- `polycart_cart_activities` is no longer created, and the `sources` column on `polycart_carts` is gone from new installs. Existing installs keep both, untouched and unused; drop them when you no longer need the old entries.
- `$cart->activities`, `CartActivityModel`, the `Activity` and `CartSource` enums, `SourceContext`, the `CartSource` middleware, `CartModel::scopeTouchedBy()` and the `touched_by` filter are removed.
- `GET /polycart/carts/{cart}/activity` and the `list-cart-activity` tool are removed in favour of `GET /polycart/history?subject_type=...&subject_id=...` and `list-polycart-history-tool`.
- The JSON API's source is `api` with a Passport access token and `web` from a browser signed in by Passport's cookie, and work outside every surface is `cli` or `code` (was `polycart.default_source`, which is removed).
