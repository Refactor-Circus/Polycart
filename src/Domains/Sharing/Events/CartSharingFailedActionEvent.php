<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart\Domains\Sharing\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Polycart\Domains\Cart\Models\CartModel;
use RefactorCircus\Polycart\Domains\Sharing\Data\ShareCartData;
use Throwable;

/**
 * `ShareCartAction` threw after it announced `CartSharingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class CartSharingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public CartModel $cart,
        public Model $member,
        public ShareCartData $data,
    ) {}
}
