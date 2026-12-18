# Cortex

When [`refactor-circus/cortex`](https://github.com/Refactor-Circus/cortex) is installed, it pulls Polycart from the suite's package registry and offers its MCP server to agents:

- **Agents can manage carts.** Every Polycart MCP tool joins Cortex's tool registry as `polycart__{tool}` (`polycart__list-carts`, `polycart__add-lines`, `polycart__convert-cart`, ...), so it never collides with another package's tool of the same name; Polycart's own MCP server keeps the plain names. Give an agent those tools, and it can list, build, share and convert carts. Cortex pulls the tools Polycart's server declares in `PolycartServer::TOOLS`; Keen's `list-polycart-history-tool`, which the server adds to its own context, is not among them.
- **Instructions and descriptions can change without a deploy.** The Polycart server is registered with Cortex as `polycart`, so its instructions get Cortex's versioned, publishable overrides, and so does each tool's description. Published overrides are served both to MCP clients and to agents.
- **Agent changes are traceable.** Anything an agent changes through a cart tool records `cortex` as its [source](sources-and-history.md), and as the surface of its audit entries.

Polycart does not require Cortex and calls nothing of it. Without Cortex, none of this runs.

## Setup

```bash
composer require refactor-circus/cortex
```

That is all: Cortex finds Polycart in Keystone's package registry and registers its server and tools. Polycart's `config/polycart.php` section tells it how:

```php
'cortex' => [
    'enabled' => true,          // false keeps Polycart away from Cortex (POLYCART_CORTEX_ENABLED)
    'server' => 'polycart',     // the server's name in Cortex
    'tools' => null,            // null for every tool, or a list of plain tool names
    'tags' => ['polycart'],     // the tags the tools are grouped under in Cortex
],
```

Offer agents a read-only subset:

```php
'tools' => ['list-cart-types', 'list-carts', 'show-cart', 'list-members'],
```

`polycart.cortex.tools` takes the plain names (`list-carts`, not `polycart__list-carts`). A server name, or a `polycart__{tool}` name, you registered with Cortex yourself, for example in Cortex's own config, keeps its registration: Cortex skips Polycart's and logs it.

## Giving an agent the cart tools

In Cortex, give the agent the tools by their `polycart__` names, from the dashboard, the API or MCP. The tools are tagged `polycart`, so filter the tool picker by that tag to find them all. The agent then calls them like any other tool:

> "Start a quote for the Acme lobby with 12 of product 42 and share it with the estimating team."

The agent would call `polycart__create-cart`, then `polycart__add-lines`, then `polycart__share-cart`.

What an agent's calls go through:

- **The same checks as MCP:** each call passes the same validation, [authorization](roles-and-permissions.md) and [add pipeline](adding-lines.md) as a call from an MCP client.
- **Its user:** with `polycart.authorization.enabled` on, the agent acts as the user whose request is running it. It can only see and change what that user can.
- **Readable refusals:** a refused call, such as out of stock, missing price, or a status move the type doesn't allow, comes back to the agent with a message and a reason code it can act on.

## Overriding instructions and descriptions

Manage overrides in Cortex, the same way as for its own server:

- **Server instructions:** the `polycart` server under *Servers*, or `/cortex/servers/polycart/instructions`
- **Tool descriptions:** each tool under *Tools*, or `/cortex/tools/{tool}/description` (the plain name or the `polycart__` one; the override is kept under the plain name)

Once published, an override replaces the text written in code:

- **MCP clients** connected to Polycart's server see the new instructions and descriptions.
- **Agents** see the new tool descriptions.
- **Rolling back:** publish an older version, or delete the override to fall back to the code.

This is useful for fitting the tools to your business without forking the package, e.g. "Quotes are only for customers on net-30 terms".

## Sources

| Called by | Source and surface recorded |
| --- | --- |
| An MCP client, directly | `mcp` |
| A Cortex agent, through the same tool | `cortex` |

Cortex registers the server and tools, tags and overrides, and enters the shared `cortex` surface for exactly as long as each cart tool runs. Keystone's MCP request then marks the call `mcp`; Polycart's `Mcp\Request` looks beneath that and keeps `cortex` for an agent's calls.

## Notes

- **Requires a Cortex version that passes agent arguments to tool request classes.** Polycart's tools each take their own request class. Earlier Cortex versions called such tools with an empty request when an agent used them; Cortex now copies the arguments across, so the same tools work for MCP clients and agents.
- **Name collisions:** Cortex registers Polycart's tools as `polycart__{tool}`, so another package's tool of the same name is kept beside Polycart's. Only a name you registered with Cortex yourself as `polycart__{tool}` wins over Polycart's. A description override is kept under the plain name, so packages sharing a tool name share its override.
