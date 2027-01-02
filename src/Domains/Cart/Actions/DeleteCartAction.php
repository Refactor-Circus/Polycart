<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart\Domains\Cart\Actions;

use Illuminate\Database\ConnectionInterface;
use RefactorCircus\Polycart\Domains\Cart\Events\CartDeletedActionEvent;
use RefactorCircus\Polycart\Domains\Cart\Events\CartDeletingActionEvent;
use RefactorCircus\Polycart\Domains\Cart\Events\CartDeletingFailedActionEvent;
use RefactorCircus\Polycart\Domains\Cart\Models\CartModel;
use Throwable;

/**
 * Soft-delete a cart. Its lines stay with it until it is pruned.
 */
final class DeleteCartAction
{
    public function __construct(private readonly ConnectionInterface $db) {}

    public function execute(CartModel $cart): void
    {
        CartDeletingActionEvent::dispatch($cart);

        try {
            $this->perform($cart);
        } catch (Throwable $exception) {
            CartDeletingFailedActionEvent::dispatch($exception, $cart);

            throw $exception;
        }

        CartDeletedActionEvent::dispatch($cart);
    }

    private function perform(CartModel $cart): void
    {
        $this->db->transaction(fn (): ?bool => $cart->delete());
    }
}
