<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart\Domains\CartLine\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Polycart\Domains\Cart\Models\CartModel;
use RefactorCircus\Polycart\Domains\CartLine\Data\UpdateLineData;
use RefactorCircus\Polycart\Domains\CartLine\Models\CartLineModel;
use Throwable;

/**
 * `UpdateLineAction` threw after it announced `LineUpdatingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class LineUpdatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public CartModel $cart,
        public CartLineModel $line,
        public UpdateLineData $data,
    ) {}
}
