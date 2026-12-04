<?php

namespace App\DataFixtures;

use App\Entity\Absence;
use App\Entity\AbsenceType;
use App\Entity\User;
use App\Enum\AbsenceStatus;
use App\Enum\DecisionOutcome;
use App\Service\WorkingDaysCalculator;
use App\Service\DecisionService;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use App\Service\AbsenceStatusTransition;
use App\Service\LeaveBalanceService;

/**
 * Demo absence requests in every status, with their decisions.
 * Fixed dates so that the demo is identical every time.
 */
class AbsenceFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(
        private readonly WorkingDaysCalculator $workingDaysCalculator,
        private readonly AbsenceStatusTransition $statusTransition,
        private readonly DecisionService $decisionService,
        private readonly LeaveBalanceService $leaveBalanceService,
    ) {}

    public function getDependencies(): array
    {
        return [UserFixtures::class, AbsenceTypeFixtures::class, LeaveBalanceFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        // Team M1
        $this->addRequest($manager, 'E1', 'PAID_LEAVE', '2026-12-07', '2026-12-11', comment: 'Vacances en famille');
        $this->addRequest($manager, 'E1', 'RTT', '2026-12-18', '2026-12-18', status: AbsenceStatus::Approved, decidedBy: 'M1');
        $this->addRequest($manager, 'E1', 'PAID_LEAVE', '2026-12-21', '2026-12-23', status: AbsenceStatus::Rejected, decidedBy: 'M1', decisionComment: 'Clôture annuelle : présence nécessaire cette semaine.');
        $this->addRequest($manager, 'E2', 'SICK_LEAVE', '2026-12-14', '2026-12-15', status: AbsenceStatus::Cancelled); // cancelled by its author (BR-04)
        $this->addRequest($manager, 'E2', 'PAID_LEAVE', '2026-12-28', '2026-12-31', status: AbsenceStatus::Cancelled, decidedBy: 'M1'); // approved, then cancelled by HR (BR-05)

        // Team M2
        $this->addRequest($manager, 'E3', 'PAID_LEAVE', '2027-01-04', '2027-01-08');
        $this->addRequest($manager, 'E4', 'RTT', '2026-12-24', '2026-12-24', status: AbsenceStatus::Approved, decidedBy: 'M2');

        // A manager's request goes to their own manager (BR-33), an HR officer's to another HR officer (BR-34)
        $this->addRequest($manager, 'M1', 'PAID_LEAVE', '2026-12-28', '2026-12-30', status: AbsenceStatus::Approved, decidedBy: 'M2');
        $this->addRequest($manager, 'HR1', 'RTT', '2027-01-11', '2027-01-11');

        $manager->flush();
    }

    private function addRequest(
        ObjectManager $manager,
        string $employee,
        string $type,
        string $start,
        string $end,
        AbsenceStatus $status = AbsenceStatus::Pending,
        ?string $decidedBy = null,
        ?string $comment = null,
        ?string $decisionComment = null,
    ): void {
        $startDate = new \DateTimeImmutable($start);
        $endDate = new \DateTimeImmutable($end);

        $absence = (new Absence())
            ->setEmployee($this->getReference($employee, User::class))
            ->setAbsenceType($this->getReference($type, AbsenceType::class))
            ->setStartDate($startDate)
            ->setEndDate($endDate)
            ->setDaysCount($this->workingDaysCalculator->countBetween($startDate, $endDate))
            ->setComment($comment);

        if (null !== $decidedBy) {
            $outcome = AbsenceStatus::Rejected === $status ? DecisionOutcome::Rejected : DecisionOutcome::Approved;
            $this->decisionService->decide($absence, $this->getReference($decidedBy, User::class), $outcome, $decisionComment);
        }

        if ($status !== $absence->getStatus()) {
            // Cancelled while pending, or approved then cancelled by HR
            $wasApproved = AbsenceStatus::Approved === $absence->getStatus();
            $this->statusTransition->apply($absence, $status);

            if ($wasApproved) {
                $this->leaveBalanceService->credit($absence); // the approval deducted its days (BR-84)
            }
        }

        $manager->persist($absence);
    }
}
