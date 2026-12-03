<?php

namespace App\Service;

use App\Entity\LeaveBalance;
use App\Entity\User;
use App\Repository\AbsenceTypeRepository;
use App\Repository\LeaveBalanceRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Creates the leave balances of a user for a year (BR-87, AS-12).
 *
 * Called when an account is created and, for every active account, when a new year opens.
 * Each active type deducted from the balance gets one balance with its annual entitlement (BR-74),
 * except for the administrator, who takes no leave (BR-19). An existing balance is never
 * overwritten, so calling it twice is harmless (BR-80).
 *
 * The entitlements are fixed here (AS-12): a new deducted type gets no balance until it is added below.
 * The balances are persisted, not flushed: the caller flushes.
 */
final class LeaveBalanceAllocator
{
    /** Days granted per year, by absence type code (AS-12) */
    private const ANNUAL_ENTITLEMENTS = [
        'PAID_LEAVE' => 25,
        'RTT' => 10,
    ];

    public function __construct(
        private readonly AbsenceTypeRepository $absenceTypeRepository,
        private readonly LeaveBalanceRepository $leaveBalanceRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return int the number of balances created
     */
    public function allocate(User $user, int $year): int
    {
        if (\in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return 0;
        }

        $created = 0;
        $types = $this->absenceTypeRepository->findBy(['deductsFromBalance' => true, 'isActive' => true]);

        foreach ($types as $type) {
            $entitlement = self::ANNUAL_ENTITLEMENTS[$type->getCode()] ?? null;
            if (null === $entitlement) {
                continue;
            }

            $existing = $this->leaveBalanceRepository->findOneBy(['user' => $user, 'absenceType' => $type, 'year' => $year]);
            if (null !== $existing) {
                continue;
            }

            $this->entityManager->persist(
                (new LeaveBalance())
                    ->setUser($user)
                    ->setAbsenceType($type)
                    ->setYear($year)
                    ->setAcquired($entitlement)
            );
            ++$created;
        }

        return $created;
    }
}