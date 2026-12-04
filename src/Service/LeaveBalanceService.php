<?php

namespace App\Service;

use App\Entity\Absence;
use App\Entity\LeaveBalance;
use App\Exception\BusinessRuleException;
use App\Repository\LeaveBalanceRepository;

/**
 * Applies the leave balance rules to an absence request (API-9).
 *
 * - deduct(): when a request is approved, checks that enough days remain, then adds them to the days taken;
 * - credit(): when an approved request is cancelled, gives its days back.
 *
 * Only types deducted from the balance are concerned (BR-74). A request counts on the year
 * of its start date (BR-85, AS-05). The balance is changed in memory only: the caller flushes.
 */
final class LeaveBalanceService
{
    public function __construct(
        private readonly LeaveBalanceRepository $leaveBalanceRepository,
    ) {
    }

    /**
     * Checks the remaining balance and adds the request's days to the days taken (BR-82, BR-83).
     *
     * @throws BusinessRuleException when no balance exists for the year (BR-80) or when too few days remain (BR-82)
     */
    public function deduct(Absence $absence): void
    {
        $balance = $this->findBalance($absence);
        if (null === $balance) {
            return;
        }

        $days = (int) $absence->getDaysCount();
        if ($balance->getRemaining() < $days) {
            throw new BusinessRuleException(\sprintf('Insufficient leave balance: %d day(s) requested, %d remaining.', $days, $balance->getRemaining()));
        }

        $balance->setTaken($balance->getTaken() + $days);
    }

    /**
     * Gives back the days of an approved request that is cancelled (BR-84).
     *
     * @throws BusinessRuleException when no balance exists for the year (BR-80)
     */
    public function credit(Absence $absence): void
    {
        $balance = $this->findBalance($absence);
        if (null === $balance) {
            return;
        }

        $balance->setTaken($balance->getTaken() - (int) $absence->getDaysCount());
    }

    /**
     * Returns the balance the request counts on, or null when its type is not deducted from a balance.
     *
     * @throws BusinessRuleException when the type is deducted but the employee has no balance for that year (BR-80)
     */
    private function findBalance(Absence $absence): ?LeaveBalance
    {
        $type = $absence->getAbsenceType();
        if (!$type->isDeductsFromBalance()) {
            return null;
        }

        $year = (int) $absence->getStartDate()->format('Y');
        $balance = $this->leaveBalanceRepository->findOneBy([
            'user' => $absence->getEmployee(),
            'absenceType' => $type,
            'year' => $year,
        ]);

        if (null === $balance) {
            throw new BusinessRuleException(\sprintf('No leave balance for type %s in %d.', $type->getCode(), $year));
        }

        return $balance;
    }
}