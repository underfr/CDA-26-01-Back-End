<?php

namespace App\Service;

use App\Entity\Absence;
use App\Enum\AbsenceStatus;
use App\Exception\InvalidStatusTransitionException;
use Psr\Clock\ClockInterface;

/**
 * The only place where the status of an absence request changes (BR-08).
 *
 * Allowed transitions (BR-02 to BR-07):
 *   PENDING  → APPROVED, REJECTED, CANCELLED
 *   APPROVED → CANCELLED
 *   REJECTED and CANCELLED are final.
 *
 * Who may trigger a transition (author, manager, HR) is checked by the voter (SEC-3), not here.
 */
class AbsenceStatusTransition
{
    public function __construct(private readonly ClockInterface $clock)
    {
    }

    public function canApply(AbsenceStatus $from, AbsenceStatus $to): bool
    {
        return match ($from) {
            AbsenceStatus::Pending => AbsenceStatus::Pending !== $to,
            AbsenceStatus::Approved => AbsenceStatus::Cancelled === $to,
            AbsenceStatus::Rejected, AbsenceStatus::Cancelled => false,
        };
    }

    /**
     * @throws InvalidStatusTransitionException when the transition is not allowed; the request is left unchanged
     */
    public function apply(Absence $absence, AbsenceStatus $to): void
    {
        $from = $absence->getStatus();

        if (!$this->canApply($from, $to)) {
            throw new InvalidStatusTransitionException($from, $to);
        }

        $absence->setStatus($to, $this->clock->now());
    }
}
