<?php

declare(strict_types=1);

use RefactorCircus\Polycart\Domains\Cart\Events\CartClearedActionEvent;
use RefactorCircus\Polycart\Domains\Cart\Events\CartConvertedActionEvent;
use RefactorCircus\Polycart\Domains\Cart\Events\CartCreatedActionEvent;
use RefactorCircus\Polycart\Domains\Cart\Events\CartDeletedActionEvent;
use RefactorCircus\Polycart\Domains\Cart\Events\CartsMergedActionEvent;
use RefactorCircus\Polycart\Domains\Cart\Events\CartTransitionedActionEvent;
use RefactorCircus\Polycart\Domains\Cart\Events\CartUpdatedActionEvent;
use RefactorCircus\Polycart\Domains\Cart\Models\CartModel;
use RefactorCircus\Polycart\Domains\Cart\Policies\CartPolicy;
use RefactorCircus\Polycart\Domains\CartLine\Events\LineAddedActionEvent;
use RefactorCircus\Polycart\Domains\CartLine\Events\LineRemovedActionEvent;
use RefactorCircus\Polycart\Domains\CartLine\Events\LinesAddedActionEvent;
use RefactorCircus\Polycart\Domains\CartLine\Events\LinesRemovedActionEvent;
use RefactorCircus\Polycart\Domains\CartLine\Events\LinesUpdatedActionEvent;
use RefactorCircus\Polycart\Domains\CartLine\Events\LineUpdatedActionEvent;
use RefactorCircus\Polycart\Domains\CartLine\Models\CartLineModel;
use RefactorCircus\Polycart\Domains\CartLine\Policies\CartLinePolicy;
use RefactorCircus\Polycart\Domains\CartType\Support\ShoppingCart;
use RefactorCircus\Polycart\Domains\Scope\Models\CartPathModel;
use RefactorCircus\Polycart\Domains\Scope\Policies\CartPathPolicy;
use RefactorCircus\Polycart\Domains\Sharing\Events\CartSharedActionEvent;
use RefactorCircus\Polycart\Domains\Sharing\Events\CartUnsharedActionEvent;
use RefactorCircus\Polycart\Domains\Sharing\Events\VisibilityChangedActionEvent;
use RefactorCircus\Polycart\Domains\Sharing\Models\CartMemberModel;
use RefactorCircus\Polycart\Domains\Sharing\Policies\CartMemberPolicy;

return [

    /*
    |--------------------------------------------------------------------------
    | CartModel Types
    |--------------------------------------------------------------------------
    |
    | Every kind of cart your application keeps — a shopping cart, a saved
    | cart, a quote, an order, a project — keyed by the string stored in the
    | carts table. Each class extends RefactorCircus\Polycart\Domains\CartType\Support\CartType and holds
    | that kind's rules. Entries here win over types a package registers.
    |
    */

    'types' => [
        'cart' => ShoppingCart::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Type
    |--------------------------------------------------------------------------
    |
    | The type $user->cart() returns when no type is given.
    |
    */

    'default_type' => 'cart',

    /*
    |--------------------------------------------------------------------------
    | Pruning
    |--------------------------------------------------------------------------
    |
    | Carts whose type gives them a lifetime are pruned by `model:prune` this
    | many days after they expire.
    |
    | prune_deleted_after_days: Deleted carts of every type, including ones
    |                           that never expire such as quotes and orders,
    |                           are pruned for good this many days after
    |                           they were deleted.
    |
    */

    'prune_after_days' => 30,

    'prune_deleted_after_days' => 30,

    /*
    |--------------------------------------------------------------------------
    | Owners, Scopes and Purchasables
    |--------------------------------------------------------------------------
    |
    | The models the JSON API and MCP tools may name, keyed by the alias a
    | caller uses. Owners are people (users); scopes are the levels of your
    | tree (teams, organizations) and implement CartScope. Nothing outside
    | these lists can be reached through them, so a caller can never make
    | the package load an arbitrary class. Code that calls the package
    | directly is not limited by them.
    |
    */

    'owners' => [
        // 'user' => App\Models\User::class,
    ],

    'scopes' => [
        // 'team' => App\Models\Team::class,
        // 'organization' => App\Models\Organization::class,
    ],

    'purchasables' => [
        // 'product' => App\Models\Product::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Tables
    |--------------------------------------------------------------------------
    |
    | The table each of Polycart's records is stored in. Set these before
    | running the migrations: the migrations, models and queries all read
    | them. A published config that lists only some tables keeps the defaults
    | for the rest.
    |
    | cart_paths: every level of the tree a cart lives in, written by the
    |             cart when it is created.
    |
    */

    'tables' => [
        'carts' => 'polycart_carts',
        'cart_paths' => 'polycart_cart_paths',
        'cart_members' => 'polycart_cart_members',
        'cart_lines' => 'polycart_cart_lines',
    ],

    /*
    |--------------------------------------------------------------------------
    | JSON API
    |--------------------------------------------------------------------------
    |
    | Every cart operation over HTTP, including the cart stats and search
    | endpoints. The package's openapi.json and its TypeScript client
    | (@refactor-circus/polycart-client) describe these routes, and a front
    | end built on the API, such as an admin UI, calls them.
    |
    | enabled:    On by default (POLYCART_ROUTES_ENABLED). Set it to false to
    |             register no route at all.
    | prefix:     The URL prefix every route sits under.
    | middleware: The middleware every route runs behind. By default
    |             ['api', 'auth:api']: callers sign in through Laravel
    |             Passport (run `php artisan passport:install`, give the
    |             `api` guard the `passport` driver in config/auth.php and
    |             add HasApiTokens to your user model). A page that runs
    |             Passport's CreateFreshApiToken signs its browser calls in
    |             with the `laravel_token` cookie; other callers send a
    |             Passport access token. To keep another guard, replace it,
    |             e.g. ['api', 'auth:sanctum']. Always keep an authentication
    |             middleware: what a signed-in caller may then do is decided
    |             by the policies and the polycart.* permissions (see
    |             Authorization below).
    |
    */

    'routes' => [
        'enabled' => filter_var(env('POLYCART_ROUTES_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'prefix' => 'polycart',
        'middleware' => ['api', 'auth:api'],
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP Server
    |--------------------------------------------------------------------------
    |
    | The same operations as the JSON API, as MCP tools for agents, served
    | over HTTP, locally over stdio, or both.
    |
    | web.enabled:     On by default (POLYCART_MCP_WEB_ENABLED): the server
    |                  answers at web.route.
    | web.middleware:  ['api', 'auth:api'] by default, Passport's guard, as for
    |                  the JSON API. Replace it to keep another guard, e.g.
    |                  ['api', 'auth:sanctum']. Always keep an authentication
    |                  middleware.
    | local.enabled:   On only when APP_ENV is `local`
    |                  (POLYCART_MCP_LOCAL_ENABLED): run it with
    |                  `php artisan mcp:start polycart`. It runs as no user,
    |                  so keep it to local development.
    |
    */

    'mcp' => [
        'web' => [
            'enabled' => filter_var(env('POLYCART_MCP_WEB_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
            'route' => 'mcp/polycart',
            'middleware' => ['api', 'auth:api'],
        ],
        'local' => [
            'enabled' => filter_var(env('POLYCART_MCP_LOCAL_ENABLED', env('APP_ENV') === 'local'), FILTER_VALIDATE_BOOLEAN),
            'handle' => 'polycart',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | Whether the JSON API, the MCP tools and the UI built on them check
    | Polycart's policies and permissions (polycart.carts.*,
    | polycart.cart-types.view, polycart.stats.view, and
    | polycart.audit.view for the whole history).
    |
    | enabled: On by default (POLYCART_AUTHORIZATION_ENABLED). Every call
    |          acts as the signed-in user: it lists only the carts that user
    |          can access, makes them the owner of carts they start, and is
    |          checked against the policies below. Off, every signed-in
    |          caller may do everything to every cart; the route middleware
    |          still requires a sign-in. Turn it off only for trusted
    |          server-to-server use.
    |
    */

    'authorization' => [
        'enabled' => filter_var(env('POLYCART_AUTHORIZATION_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    /*
    |--------------------------------------------------------------------------
    | Policies
    |--------------------------------------------------------------------------
    |
    | The policy the Gate uses for each model. The JSON API and MCP tools
    | check every call against these while authorization is on. By default a
    | cart's owner may do anything, everyone else gets what their role or
    | their polycart.carts.* permissions grant, lines and members follow
    | their cart, and a cart's tree paths can be seen by whoever sees the
    | cart but never changed. Every model has an entry: point one at your
    | own class to replace its policy; the CartModel entry covers every cart
    | type's subclass.
    |
    */

    'policies' => [
        CartModel::class => CartPolicy::class,
        CartLineModel::class => CartLinePolicy::class,
        CartMemberModel::class => CartMemberPolicy::class,
        CartPathModel::class => CartPathPolicy::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit
    |--------------------------------------------------------------------------
    |
    | Polycart keeps no history of its own. refactor-circus/keen, the
    | suite's audit log, is installed with Polycart: it records every change
    | Polycart makes. Polycart serves that history itself, through the
    | `GET /polycart/history` route (polycart.history.index, behind the JSON
    | API's middleware above) and the `list-polycart-history-tool` MCP tool.
    | Guests are refused; the whole history needs the polycart.audit.view
    | ability, one cart's history `view` on that cart. Keen's
    | `keen.history.enabled` turns history off for every package.
    |
    | enabled:              On by default (POLYCART_AUDIT_ENABLED). Set it to
    |                       false to keep Polycart out of the audit log: Keen
    |                       records nothing of Polycart's, the history route
    |                       answers 404 and the history tool is not offered.
    | keen.history.routes:  Whether Polycart registers its history route. On
    |                       by default (POLYCART_KEEN_HISTORY_ROUTES); only
    |                       the boolean true serves it. Read when the routes
    |                       load, so re-run `route:cache` after changing it.
    | keen.history.mcp:     Whether Polycart's MCP server offers the history
    |                       tool. On by default (POLYCART_KEEN_HISTORY_MCP);
    |                       only the boolean true offers it.
    |
    | With Laravel Pennant, `audit.enabled` is only the starting value of the
    | `polycart.keen` flag, which then decides, for everyone.
    |
    */

    'audit' => [
        'enabled' => filter_var(env('POLYCART_AUDIT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'keen' => [
        'history' => [
            'routes' => filter_var(env('POLYCART_KEEN_HISTORY_ROUTES', true), FILTER_VALIDATE_BOOLEAN),
            'mcp' => filter_var(env('POLYCART_KEEN_HISTORY_MCP', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Spotlight
    |--------------------------------------------------------------------------
    |
    | refactor-circus/spotlight, the suite's analytics, tracks these events
    | for signed-in users when it is installed. Without it, nothing reads
    | this section.
    |
    | enabled: On by default (POLYCART_SPOTLIGHT_ENABLED). With Laravel Pennant
    |          this is only the starting value of `polycart.spotlight`.
    | events:  The events to track, by class, and the name of each in your
    |          analytics. Each stores the keys of its models and its enums,
    |          numbers and booleans, never text. Remove a line to stop
    |          tracking it, or add any other event of Polycart's, such as a
    |          failed one (`...FailedActionEvent`). `spotlight.events` in
    |          Spotlight's own config wins over this list.
    |
    */

    'spotlight' => [
        'enabled' => filter_var(env('POLYCART_SPOTLIGHT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'events' => [
            CartCreatedActionEvent::class => 'Cart Created',
            CartUpdatedActionEvent::class => 'Cart Updated',
            CartClearedActionEvent::class => 'Cart Cleared',
            CartDeletedActionEvent::class => 'Cart Deleted',
            CartConvertedActionEvent::class => 'Cart Converted',
            CartTransitionedActionEvent::class => 'Cart Transitioned',
            CartsMergedActionEvent::class => 'Carts Merged',
            CartSharedActionEvent::class => 'Cart Shared',
            CartUnsharedActionEvent::class => 'Cart Unshared',
            VisibilityChangedActionEvent::class => 'Cart Visibility Changed',
            LineAddedActionEvent::class => 'Cart Line Added',
            LinesAddedActionEvent::class => 'Cart Lines Added',
            LineUpdatedActionEvent::class => 'Cart Line Updated',
            LinesUpdatedActionEvent::class => 'Cart Lines Updated',
            LineRemovedActionEvent::class => 'Cart Line Removed',
            LinesRemovedActionEvent::class => 'Cart Lines Removed',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cortex
    |--------------------------------------------------------------------------
    |
    | When refactor-circus/cortex is installed, it pulls the package itself:
    | Polycart's MCP server joins Cortex's registry, so its instructions can
    | be overridden, and so do its tools, so Cortex agents can manage carts.
    | Polycart calls nothing of Cortex's; Cortex reads this section.
    |
    | enabled: On by default (POLYCART_CORTEX_ENABLED); false keeps Polycart
    |          away from Cortex's agents. It does nothing without Cortex
    |          installed.
    | server:  The server's name in Cortex.
    | tools:   null offers every tool; a list of tool names, such as
    |          ['list-carts', 'show-cart'], offers only those.
    | tags:    The tags the tools are grouped under in Cortex.
    |
    */

    'cortex' => [
        'enabled' => filter_var(env('POLYCART_CORTEX_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'server' => 'polycart',
        'tools' => null,
        'tags' => ['polycart'],
    ],

];
