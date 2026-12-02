<?php

namespace App\Service;

use App\Entity\Absence;
use App\Entity\User;
use App\Enum\AbsenceStatus;
use App\Exception\BusinessRuleException;
use App\Repository\AbsenceRepository;
use Psr\Clock\ClockInterface;

/**
 * Business rules applied when an employee submits an absence request (BR-10 to BR-17).
 */
class AbsenceRequestService
{
    /** "Today" is evaluated in Paris time (AS-10). */
    private const TIMEZONE = 'Europe/Paris';

    public function __construct(
        private readonly AbsenceRepository $absenceRepository,
        private readonly WorkingDaysCalculator $workingDaysCalculator,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * Checks a new request and completes it before it is saved:
     * the author is the given employee (BR-10) and the number of days is computed (BR-16).
     * The status stays PENDING (BR-01).
     *
     * @throws BusinessRuleException when a rule is broken; the request is then left unchanged
     */
    public function submit(Absence $absence, User $employee): void
    {
        $start = $absence->getStartDate();
        $end = $absence->getEndDate();

        if ($end < $start) {
            throw new BusinessRuleException('The end date cannot be before the start date.'); // BR-12
        }

        $today = $this->clock->now()->setTimezone(new \DateTimeZone(self::TIMEZONE))->format('Y-m-d');
        if ($start->format('Y-m-d') < $today) {
            throw new BusinessRuleException('The start date cannot be in the past.'); // BR-13
        }

        if (!$absence->getAbsenceType()->isActive()) {
            throw new BusinessRuleException('This absence type can no longer be requested.'); // BR-14
        }

        $daysCount = $this->workingDaysCalculator->countBetween($start, $end);
        if (0 === $daysCount) {
            throw new BusinessRuleException('The request must contain at least one working day.'); // BR-17
        }

        $overlapping = $this->absenceRepository->findOverlapping($employee, $start, $end, [AbsenceStatus::Pending, AbsenceStatus::Approved]);
        if ([] !== $overlapping) {
            throw new BusinessRuleException('This period overlaps one of your pending or approved requests.'); // BR-15
        }

        $absence->setEmployee($employee)->setDaysCount($daysCount);
    }
}
