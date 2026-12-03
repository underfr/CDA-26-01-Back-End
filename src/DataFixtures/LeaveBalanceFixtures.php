<?php

namespace App\DataFixtures;

use App\Entity\AbsenceType;
use App\Entity\LeaveBalance;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Demo leave balances for 2026: paid leave and RTT, the two types deducted from the balance (BR-74).
 *
 * Every account except the administrator gets one balance per type (BR-19, BR-80).
 * The days of the approved requests are deducted later by AbsenceFixtures, through DecisionService,
 * so they start at 0 here. Only E3 has days taken before the requests of the demo.
 */
class LeaveBalanceFixtures extends Fixture implements DependentFixtureInterface
{
    private const YEAR = 2026;
    private const PAID_LEAVE_ACQUIRED = 25;
    private const RTT_ACQUIRED = 10;

    public function getDependencies(): array
    {
        return [UserFixtures::class, AbsenceTypeFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        // account => [paid leave days already taken, RTT days already taken]
        $daysTaken = [
            'HR1' => [0, 0],
            'HR2' => [0, 0],
            'M2' => [0, 0],
            'M1' => [0, 0],
            'E1' => [0, 0],
            'E2' => [0, 0],
            'E3' => [23, 0], // taken earlier in the year: only 2 days left, shows the refusal for insufficient balance (BR-82)
            'E4' => [0, 0],
            'E5' => [0, 0],
        ];

        $paidLeave = $this->getReference('PAID_LEAVE', AbsenceType::class);
        $rtt = $this->getReference('RTT', AbsenceType::class);

        foreach ($daysTaken as $name => [$paidLeaveTaken, $rttTaken]) {
            $user = $this->getReference($name, User::class);

            $manager->persist($this->balance($user, $paidLeave, self::PAID_LEAVE_ACQUIRED, $paidLeaveTaken));
            $manager->persist($this->balance($user, $rtt, self::RTT_ACQUIRED, $rttTaken));
        }

        $manager->flush();
    }

    private function balance(User $user, AbsenceType $type, int $acquired, int $taken): LeaveBalance
    {
        return (new LeaveBalance())
            ->setUser($user)
            ->setAbsenceType($type)
            ->setYear(self::YEAR)
            ->setAcquired($acquired)
            ->setTaken($taken);
    }
}
