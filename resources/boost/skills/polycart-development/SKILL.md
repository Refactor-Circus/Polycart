---
name: polycart-development
description: >
  Model shopping carts, saved carts, quotes, orders, and nested project carts with the
  refactor-circus/polycart package: define CartType classes, add lines, price them, move statuses,
  convert between types, and merge guest carts in Laravel applications.
license: MIT
metadata:
  author: Jay Fletcher
---

# Polycart

Use this skill when a Laravel application needs carts, or anything shaped like a cart (a quote, an order, a wishlist, a project with sets and openings), through `refactor-circus/polycart`.

## Primary Goal

- give every kind of cart a `CartType` class that holds its rules, so application code never branches on the type key

## Workflow

### 1. Install

```bash
composer require refactor-circus/polycart
php artisan vendor:publish --tag="polycart-migrations"
php artisan vendor:publish --tag="polycart-config"
php artisan migrate
```

To rename tables, set `polycart.tables` (`carts`, `cart_paths`, `cart_members`, `cart_lines`) in the published config before migrating; keys left out keep their default.

### 2. Define one type per kind of cart

- Extend `RefactorCircus\Polycart\Domains\CartType\Support\CartType` and override only what differs. The overridable methods are:
  - `statuses()` and `transitions()`
  - `requiresPrice()`, `accepts()` and `price()`
  - `convertsTo()` and `convertedFrom()`
  - `parents()` and `requiresParent()`
  - `lifetime()`
  - `mergesLines()` and `fingerprint()`
  - `prepareOptions()` and `prepareMeta()`
  - `validate()`
- Statuses are a string-backed enum. The first case is the initial status.
- Register the type in `config/polycart.php` under `types` as `'key' => Class::class`. From a package, use `Polycart::types()->register()`.
- Optionally return a `CartModel` subclass from `model()`, and set `protected static ?string $cartType = 'key';` on that subclass.

### 3. Give owners carts

- Add `RefactorCircus\Polycart\Domains\Cart\Concerns\HasCarts` to the owner model. `$user->cart('quote')` returns the active cart and creates one when there is none.
- Guests: call `Polycart::active('cart', session()->getId())`. At login, call `Polycart::merge($guestCart, $user->cart())`.

### 4. Teams, organizations and sharing (optional)

- Implement `RefactorCircus\Polycart\Domains\Scope\Contracts\CartScope::parentCartScope()` on each tree level (team → organization → null).
- Implement `RefactorCircus\Polycart\Domains\Scope\Contracts\CartParticipant::cartScopes()` on users, returning the teams they are on directly.
- Start carts in a scope: `$user->cart(scope: $team)` or `Polycart::create('quote', $user, scope: $team)`. The cart is locked to that tree.
- Share: `Polycart::share($cart, $userOrTeam, 'editor')`. Only members inside the cart's top-level scope can be added. Remove with `Polycart::unshare($cart, $member)`.
- Visibility: `$cart->setVisibility(Visibility::Scope|Boundary)`.
- Check access with `$user->can('update', $cart)`, `$cart->allows($user, 'checkout')`, and `$user->accessibleCarts()`.
- Each type owns its roles in `roles()`. Guard a single status move with `transitionAbility()`.

### 5. Work with lines

- Add: `$cart->add($model, $qty, options: [...], meta: [...], unitPrice: null)`. Pass `null` as the model for a custom line.
- Add several lines, all or nothing: `$cart->addLines([['purchasable' => $model, 'quantity' => 2], ...])`. The API (`POST .../lines` with `lines: [...]`) and MCP (`add-lines`) only add in batches.
- Custom add rules (stock, customer checks, discounts) are pipeline stages. Override `CartType::addLineStages()` and use `self::insertStagesAfter(parent::addLineStages(), BuildLine::class, [CheckStock::class])`.
- A stage takes `handle(PendingLine $line, Closure $next)` and refuses with `$line->reject($message, $reason)`. Catch `LineRejectedException`, which has `reason` and `index`.
- Remove: `$cart->remove($line)` or `$cart->clear()`. Change a quantity with `$cart->updateLine($line, $qty)`. Change or remove several lines at once, all or nothing, with `$cart->updateLines([...])` and `$cart->removeLines([...])`. The API and MCP only change lines in batches (`PATCH`/`DELETE .../lines`, `update-lines`, `remove-lines`).
- Totals: `$cart->subtotal()` returns integer minor units.
- Calling an Action directly, pass its Data object, never an array: `app(AddLinesAction::class)->execute($cart, new AddLinesData([new AddLineData(purchasable: $lock, quantity: 12)]))`, `app(UpdateCartAction::class)->execute($cart, new UpdateCartData(label: 'Lobby'))`. Each Data (`RefactorCircus\Polycart\Domains\{Domain}\Data\*`) holds its validation `rules()`; build one from untrusted input with `XData::from($input)`, which validates. The facade and `CartModel` helpers build the Data for you.
- Pricing: implement `RefactorCircus\Polycart\Domains\CartLine\Contracts\Purchasable::unitPriceFor()` on the model, or bind `RefactorCircus\Polycart\Domains\CartLine\Contracts\PriceResolver`.

### 6. Move and convert

- Change status with `$cart->transitionTo(Enum::Case)`. Read it with `$cart->currentStatus()`.
- Convert with `$cart->convertTo('quote')`, which copies the cart, or `Polycart::convert($cart, 'order', copy: false)`, which retypes it in place.

### 7. Expose carts over the JSON API and MCP (optional)

Polycart is API plus MCP, with no PHP UI. Atrium v2 is the optional UI: a separate package that loads Polycart's Atrium module (JavaScript built into `dist/atrium/`, declared in `composer.json`'s `extra.atrium`), whose pages call the JSON API, so it needs the API on.

- JSON API: it is on by default (`polycart.routes.enabled`, env `POLYCART_ROUTES_ENABLED`; `false` registers no route). Its auth middleware, `polycart.routes.middleware`, defaults to Passport's `['api', 'auth:api']` (and so does `polycart.mcp.web.middleware`): Polycart requires `laravel/passport`, so run `php artisan passport:install`, give the `api` guard the `passport` driver in `config/auth.php` and add `HasApiTokens` to the user model. To keep another guard, override the middleware (e.g. `['api', 'auth:sanctum']`). Atrium 2.1's page calls the API with Passport's `laravel_token` cookie; the module needs Atrium 2.1 (shared API `2.0`).
- List the models callers may name in `polycart.owners`, `polycart.scopes` and `polycart.purchasables`, keyed by alias.
- With `polycart.authorization.enabled` on (the default, env `POLYCART_AUTHORIZATION_ENABLED`; a v2.0 config's plain bool `polycart.authorization.enabled` is still read), every call acts as the signed-in user and is checked against the policies in `polycart.policies`. By default the cart's owner may do anything and everyone else gets what their role grants, or what Polycart's abilities grant them in the cart's scope or everywhere (`polycart.carts.view`, `.update`, `.delete`, `.share`, `.transition`, `.convert`, `.manage` for a type's own abilities; `polycart.carts.view` everywhere also widens lists, search and stats to every cart). Listing types needs `polycart.cart-types.view` and stats `polycart.stats.view` (`admin` and `member` by default; the cart abilities and `polycart.audit.view`, for Polycart's whole history, `admin` only). They are defined in Keystone's `Abilities` (`PolycartAbilities`) and asked through Keystone's `Permissions`: with Guardian run `guardian:sync-permissions`, without a role store define them on the Gate. Swap a policy by pointing its model at your own class there; every model (`CartModel`, `CartLineModel`, `CartMemberModel`, `CartPathModel`) has an entry. With it off, every signed-in caller may do everything to every cart (authentication from the route middleware still applies).
- Stats: `GET {prefix}/stats` (`polycart.stats.show`) answers `{"data": {"by_type": [{"type": "cart", "count": 3}, ...], "recent": [...]}}`: a count of the caller's accessible, unexpired carts for every registered type (registry order, zeros included) and the 5 most recently updated accessible carts with `lines_count`. In code: `app(ShowCartStatsAction::class)->execute($user)`.
- Search: `GET {prefix}/search?q=lobby` (`polycart.search.index`) finds accessible carts whose label contains `q` or whose id starts with it, answered like `GET {prefix}/carts` (newest first, cursor paged with `per_page` up to 200 and `cursor`). `q` is required, at most 191 characters.
- MCP: the web server (`polycart.mcp.web`, `/mcp/polycart`, `POLYCART_MCP_WEB_ENABLED`) is on by default behind `['api', 'auth:api']`; the local server (`polycart.mcp.local`, `php artisan mcp:start polycart`, `POLYCART_MCP_LOCAL_ENABLED`) is on only when `APP_ENV` is `local`. The tools match the API one-to-one: `list-cart-types`, `cart-stats`, `list-carts` (its `search` argument is the search), `show-cart`, `create-cart`, `active-cart`, `update-cart`, `delete-cart`, `clear-cart`, `transition-cart`, `convert-cart`, `merge-carts`, `add-lines`, `update-lines`, `remove-lines`, `list-members`, `share-cart`, `unshare-cart`, `set-visibility`, plus `list-polycart-history-tool` for the audit history, Polycart's or one cart's (`GET {prefix}/history?subject_type=...&subject_id=...` over HTTP). Polycart serves that route (`Keen::historyRoutes('polycart')`) and adds that tool (`Keen::historyTools('polycart')`) through Keen, installed with Polycart, while `polycart.keen.history.routes` / `polycart.keen.history.mcp` are `true` (both on by default); the route answers, and the tool is offered, only while `polycart.audit.enabled` is on. Each tool answers structured content shaped like the JSON API: a cart, line or member under `data`, a list under `data` with its page under `meta` (`list-carts` pages by cursor), and declares an output schema for it.
- OpenAPI and the client: the package root's `openapi.json` describes every `polycart.*` route. `client/` is the TypeScript client `@refactor-circus/polycart-client`, installed as a git dependency on the release tag (`github:refactor-circus/polycart#v2.1.0&path:/client` with pnpm): `createPolycartClient({ baseUrl: 'https://app.test/polycart', credentials: 'include' })`, then `client.GET('/stats')` or `client.GET('/search', { params: { query: { q: 'lobby' } } })`.
- Changing a route, request or resource in the package: run `composer client:generate` (needs Node), which regenerates `openapi.json`, `client/src/schema.d.ts` and `client/openapi.sha256`, and commit them. `tests/Feature/OpenApiTest.php` and the CI `client` job fail while they are stale. Never edit them by hand.

### 8. Record where carts come from and what happened to them

- Every cart records a `source`: the refactor-circus/keystone `Surface` it was created (or last converted) through: `web` (the JSON API from a browser signed in by Passport's cookie, such as Atrium), `api` (the JSON API with a Passport access token), `mcp`, `cortex`, `cli` or `code`.
- Name your own surface with `Polycart::usingSource('import', fn () => ...)` (Keystone's `Surface::using()`), or for your routes with `app(Surface::class)->route('checkout.', 'web')`.
- Polycart keeps no history of its own. `refactor-circus/keen` is installed with Polycart (run `php artisan migrate` for its tables) and records every change made through the package in the suite-wide audit log with source `polycart`; line, sharing, merge and conversion entries are about the cart, a merge names `merged_from` and a conversion copy `converted_from`. The events implement `RefactorCircus\Keen\Audit\Contracts\Auditable`; carts and lines are labelled through `RefactorCircus\Keen\Audit\AuditHooks`.
- Record your own events with `Keen::record('cart.exported')->source('polycart')->on($cart)->with([...])->save()`.
- Query carts with `CartModel::query()->fromSource('mcp')`; read history from `GET {prefix}/history?subject_type=...&subject_id=...` or `list-polycart-history-tool`, both served through Keen. One cart's history needs `view` on the cart; Polycart's whole history needs `polycart.audit.view` (Polycart's rule, registered with `Keen::authorizeHistory('polycart', ...)`).
- Write changes through the package's methods, not raw Eloquent updates, or they are not recorded.
- Set `polycart.audit.enabled` to `false` to keep Polycart out of the audit log; Polycart then offers no history (the route answers 404, the tool is not offered).

### 9. Let Cortex agents manage carts (optional)

- Install `refactor-circus/cortex`. Cortex pulls Polycart from the package registry itself: it registers the MCP server as `polycart` and every MCP tool in its tool registry as `polycart__{tool}` (`polycart__add-lines`; the MCP server keeps the plain names), with no call from Polycart.
- Limit the tools with `polycart.cortex.tools` (a list of plain names, `list-carts`), or opt out with `polycart.cortex.enabled` false (`POLYCART_CORTEX_ENABLED=false`).
- The tools are tagged `polycart` in Cortex's tool pickers; change the tags with `polycart.cortex.tags`.
- Override the server instructions and tool descriptions in Cortex; the published versions are served to MCP clients and agents.
- Agent changes record `cortex` as their source and audit surface.

## Rules, References, and Templates

- no additional resource files for this skill

## Examples

- A B2B shop has four types: `cart` (45-day lifetime, converts to `saved`, `quote` and `order`), `saved`, `quote` (requires prices, Draft → Submitted → Accepted, converts to `order`), and `order`. Checkout calls `$cart->convertTo('order', copy: false)`, then `->transitionTo(OrderStatus::Processing)`.
- A project carts tree has three types. `project` returns `[]` from `parents()`. `set` returns `['project']` from `parents()` and requires a parent. `opening` returns `['set']` from `parents()`, requires a parent, and returns false from `mergesLines()`.
- Events: every model fires one event class per Eloquent hook (`CartCreatingEvent`, `CartLineSavedEvent`, ...), and every action fires a start and a finish event (`LineAddingActionEvent` → `LineAddedActionEvent`). Each action's writes run in one transaction, and finish events fire after commit and only on success. Listen to `ActionFinishedEvent` for all of them. In tests, fake only the events you assert on, e.g. `Event::fake([LineAddedActionEvent::class])`. Assert refusals with `LineRejectedException`, `InvalidTransitionException`, `InvalidConversionException` and `InvalidParentException`.

## Anti-patterns

- Do not branch on `$cart->type === 'quote'` in application code. Put that behaviour in the type class.
- Do not store prices as floats. Pass and read integer minor units.
- Do not share one status enum across types. Each type owns its lifecycle.
- In tests of a host's API calls, sign in to the `api` guard: `Passport::actingAs($user)` or `$this->actingAs($user, 'api')`; a session sign-in alone gets 401.
- Do not remove the authentication middleware from `polycart.routes.middleware` or `polycart.mcp.web.middleware`, and do not turn `polycart.authorization.enabled` off outside trusted server-to-server use: off, every signed-in caller can read and change every cart.
- Do not write `type` or `status` columns directly. Use `convertTo()` and `transitionTo()`, which enforce the type's rules and fire events.
