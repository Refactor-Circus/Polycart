<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart\Domains\Cart\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Polycart\Domains\Cart\Data\TransitionCartData;
use RefactorCircus\Polycart\Domains\Cart\Models\CartModel;
use Throwable;

/**
 * `TransitionCartAction` threw after it announced
 * `CartTransitioningActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class CartTransitioningFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public CartModel $cart,
        public TransitionCartData $data,
    ) {}
}
