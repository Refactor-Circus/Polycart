<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart\Support\Authorization;

use RefactorCircus\Keystone\Authorization\Abilities;

/**
 * The abilities Polycart checks, declared in Keystone's `Abilities` registry
 * from `PolycartServiceProvider::boot()`, so a role store can list and grant
 * them.
 *
 * They are for staff: a shopper needs none of them to start, list and manage
 * their own carts, or to use what their role on a shared cart grants. The
 * `polycart.carts.*` abilities reach other people's carts, in the cart's
 * scope (a team) or everywhere; a global `polycart.carts.view` also lists
 * every cart. `polycart.audit.view` reads Polycart's whole history, which
 * Keen serves; one cart's history needs only `view` on the cart. `grantTo`
 * names the default roles a role store may seed with each: `admin` gets
 * every one (none is destructive beyond a single cart);
 * `member` gets what a front end's screens and widgets browse without
 * reaching anyone else's carts: the cart types and the dashboard stats.
 */
final class PolycartAbilities
{
    /**
     * Every ability Polycart declares, with its description.
     *
     * @var array<string, string>
     */
    public const array ABILITIES = [
        'polycart.carts.view' => "View other people's carts, their lines, members and tree, and list every cart.",
        'polycart.carts.update' => "Edit other people's carts: rename them, change, clear and merge their lines.",
        'polycart.carts.delete' => "Delete other people's carts.",
        'polycart.carts.share' => "Share other people's carts, change their members and visibility.",
        'polycart.carts.transition' => "Move other people's carts between statuses.",
        'polycart.carts.convert' => "Convert other people's carts to another type.",
        'polycart.carts.manage' => "Use the abilities a cart type adds, such as approve or checkout, on other people's carts.",
        'polycart.cart-types.view' => 'List the registered cart types.',
        'polycart.stats.view' => 'See cart counts by type and the recent carts (the dashboard widgets).',
        'polycart.audit.view' => "Read Polycart's whole history in the audit log.",
    ];

    /**
     * What the default `member` role holds.
     *
     * @var array<int, string>
     */
    private const array FOR_MEMBER = ['polycart.cart-types.view', 'polycart.stats.view'];

    /**
     * Define every Polycart ability in the registry.
     */
    public static function define(Abilities $abilities): void
    {
        foreach (self::ABILITIES as $ability => $description) {
            $abilities->define($ability, $description, self::grantTo($ability));
        }
    }

    /**
     * The default roles an ability is granted to.
     *
     * @return array<int, string>
     */
    public static function grantTo(string $ability): array
    {
        $roles = ['admin'];

        if (in_array($ability, self::FOR_MEMBER, true)) {
            $roles[] = 'member';
        }

        return $roles;
    }
}
