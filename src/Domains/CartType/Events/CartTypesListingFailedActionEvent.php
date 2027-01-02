<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart\Domains\CartType\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ListCartTypesAction` threw after it announced
 * `CartTypesListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class CartTypesListingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    //

    public function __construct(
        public Throwable $exception,
    ) {}
}
