<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart\Domains\Cart\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Polycart\Domains\Cart\Data\ActiveCartData;
use Throwable;

/**
 * `ActiveCartAction` threw after it announced
 * `ActiveCartResolvingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ActiveCartResolvingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ActiveCartData $data,
        public Model|string $owner,
        public ?Model $scope,
    ) {}
}
