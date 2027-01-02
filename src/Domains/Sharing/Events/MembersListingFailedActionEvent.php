<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart\Domains\Sharing\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Polycart\Domains\Cart\Models\CartModel;
use Throwable;

/**
 * `ListMembersAction` threw after it announced `MembersListingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class MembersListingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public CartModel $cart,
    ) {}
}
