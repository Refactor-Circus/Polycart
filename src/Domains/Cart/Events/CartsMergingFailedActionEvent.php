<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart\Domains\Cart\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keen\Audit\Contracts\Auditable;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Polycart\Domains\Cart\Models\CartModel;
use Throwable;

/**
 * `MergeCartsAction` threw after it announced `CartsMergingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class CartsMergingFailedActionEvent implements ActionFailedEvent, Auditable
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public CartModel $from,
        public CartModel $into,
    ) {}

    /**
     * The cart the lines are merged into, whose state the audit log snapshots.
     */
    public function auditSubject(): CartModel
    {
        return $this->into;
    }

    /**
     * @return array<string, mixed>
     */
    public function auditContext(): array
    {
        return ['merged_from' => $this->from->id];
    }
}
