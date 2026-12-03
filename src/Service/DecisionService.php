<?php

namespace App\Service;

use App\Entity\Absence;
use App\Entity\Decision;
use App\Entity\User;
use App\Enum\AbsenceStatus;
use App\Enum\DecisionOutcome;
use App\Exception\AbsenceAlreadyProcessedException;
use App\Exception\BusinessRuleException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * A manager or HR approves or rejects an absence request (BR-35 to BR-38).
 * Whether this user may decide on this request is checked by AbsenceVoter::DECIDE, not here.
 * Approving a request deducts its days from the employee's leave balance (BR-41, BR-82, BR-83).
 */
class DecisionService
{
    public function __construct(
        private readonly AbsenceStatusTransition $statusTransition,
        private readonly EntityManagerInterface $entityManager,
        private readonly ClockInterface $clock,
        private readonly LeaveBalanceService $leaveBalanceService,
    ) {
    }

    /**
     * Records the decision, adds it to the request's history and updates the request's status.
     * The caller flushes.
     *
     * The balance is checked before anything changes: when it is too low, the request stays PENDING
     * and no decision is recorded.
     *
     * @throws AbsenceAlreadyProcessedException when the request is no longer PENDING (BR-35)
     * @throws BusinessRuleException            when a rejection has no comment (BR-37),
     *                                          or when an approval exceeds the leave balance (BR-41, BR-82)
     */
    public function decide(Absence $absence, User $decidedBy, DecisionOutcome $outcome, ?string $comment = null): Decision
    {
        if (AbsenceStatus::Pending !== $absence->getStatus()) {
            throw new AbsenceAlreadyProcessedException($absence->getStatus());
        }

        $comment = null === $comment || '' === trim($comment) ? null : trim($comment);
        if (DecisionOutcome::Rejected === $outcome && null === $comment) {
            throw new BusinessRuleException('A comment is required to reject a request.');
        }

        if (DecisionOutcome::Approved === $outcome) {
            $this->leaveBalanceService->deduct($absence);
        }

        $this->statusTransition->apply($absence, AbsenceStatus::from($outcome->value));
        $decision = new Decision($absence, $decidedBy, $outcome, $this->clock->now(), $comment);
        $this->entityManager->persist($decision);

        return $decision;
    }
}