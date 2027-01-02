<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart\Domains\CartLine\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Polycart\Domains\Cart\Models\CartModel;
use RefactorCircus\Polycart\Domains\CartLine\Data\AddLineData;
use Throwable;

/**
 * `AddLineAction` threw after it announced `LineAddingActionEvent`. Carries
 * what that event does, plus the exception, which still reaches the caller.
 */
final class LineAddingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public CartModel $cart,
        public AddLineData $data,
    ) {}
}
