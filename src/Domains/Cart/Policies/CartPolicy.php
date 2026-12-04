<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart\Domains\Cart\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Polycart\Domains\Cart\Models\CartModel;
use RefactorCircus\Polycart\Support\Policies\Policy;

/**
 * Answers `$user->can(...)` for carts.
 *
 * The cart's owner may do anything. Everyone else gets what their role on the
 * cart grants, as the cart's type defines it, or what a role store grants them
 * through Polycart's `polycart.carts.*` abilities, in the cart's scope or
 * everywhere (staff managing other people's carts). Any ability a type adds —
 * `checkout`, `approve` — works without a method here, and a role store grants
 * it with `polycart.carts.manage`. Point `polycart.policies` at your own class
 * to replace this one.
 */
class CartPolicy extends Policy
{
    /**
     * Listings are already limited to the carts the user can access, so
     * anyone signed in may list their own; `viewAll` widens them.
     */
    public function viewAny(Model $user): bool
    {
        return true;
    }

    /**
     * Whether listings, search and stats cover every cart rather than only
     * those the user can access.
     */
    public function viewAll(Model $user): bool
    {
        return $this->permits($user, 'polycart.carts.view');
    }

    /**
     * A user always owns the carts they start.
     */
    public function create(Model $user): bool
    {
        return true;
    }

    /**
     * Listing the registered cart types.
     */
    public function viewTypes(Model $user): bool
    {
        return $this->permits($user, 'polycart.cart-types.view');
    }

    /**
     * Reading the cart stats a dashboard shows.
     */
    public function viewStats(Model $user): bool
    {
        return $this->permits($user, 'polycart.stats.view');
    }

    public function view(Model $user, CartModel $cart): bool
    {
        return $this->ownsOrAllows($user, $cart, 'view', 'polycart.carts.view');
    }

    public function update(Model $user, CartModel $cart): bool
    {
        return $this->ownsOrAllows($user, $cart, 'update', 'polycart.carts.update');
    }

    public function delete(Model $user, CartModel $cart): bool
    {
        return $this->ownsOrAllows($user, $cart, 'delete', 'polycart.carts.delete');
    }

    public function share(Model $user, CartModel $cart): bool
    {
        return $this->ownsOrAllows($user, $cart, 'share', 'polycart.carts.share');
    }

    /**
     * Moving to a status needs whatever ability the type names for that move.
     */
    public function transition(Model $user, CartModel $cart, string $status): bool
    {
        $statuses = $cart->cartType()->statuses();
        $to = $statuses === null ? null : $statuses::tryFrom($status);

        $ability = $to === null ? 'transition' : $cart->cartType()->transitionAbility($cart->currentStatus(), $to);

        return $this->ownsOrAllows($user, $cart, $ability, 'polycart.carts.transition');
    }

    /**
     * Converting needs whatever ability the type names for that target.
     */
    public function convert(Model $user, CartModel $cart, string $to): bool
    {
        return $this->ownsOrAllows($user, $cart, $cart->cartType()->conversionAbility($to), 'polycart.carts.convert');
    }

    /**
     * Any other ability is looked up in the type's roles.
     *
     * @param  array<int, mixed>  $arguments
     */
    public function __call(string $ability, array $arguments): bool
    {
        [$user, $cart] = $arguments + [null, null];

        return $user instanceof Model && $cart instanceof CartModel && $this->ownsOrAllows($user, $cart, $ability, 'polycart.carts.manage');
    }

    /**
     * The owner, a role on the cart that grants the type's ability, or the
     * Polycart ability in the cart's scope (or everywhere).
     */
    protected function ownsOrAllows(Model $user, CartModel $cart, string $ability, string $permission): bool
    {
        return $this->owns($user, $cart)
            || $cart->allows($user, $ability)
            || $this->permits($user, $permission, $cart->anchor);
    }

    /**
     * Whether the role store grants the user a Polycart ability, in a scope
     * or everywhere.
     */
    protected function permits(Model $user, string $permission, ?Model $scope = null): bool
    {
        return $user instanceof Authenticatable && $this->allowsAbility($user, $permission, $scope);
    }
}
