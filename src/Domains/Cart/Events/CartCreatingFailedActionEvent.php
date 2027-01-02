<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart\Domains\Cart\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Polycart\Domains\Cart\Data\CreateCartData;
use Throwable;

/**
 * `CreateCartAction` threw after it announced `CartCreatingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class CartCreatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public CreateCartData $data,
        public Model|string|null $owner,
        public ?Model $scope,
    ) {}
}
