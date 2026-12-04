<?php

namespace App\DataFixtures;

use App\Entity\AbsenceType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Demo absence types. Each one is referenced by its code (e.g. "PAID_LEAVE").
 */
class AbsenceTypeFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // code => [label, deducted from balance, active]
        $types = [
            'PAID_LEAVE' => ['Congés payés', true, true],
            'RTT' => ['RTT', true, true],
            'SICK_LEAVE' => ['Arrêt maladie', false, true],
            'UNPAID_LEAVE' => ['Congé sans solde', false, true],
            'TRAINING' => ['Formation', false, false], // no longer offered (BR-73, FT-25)
        ];

        foreach ($types as $code => [$label, $deductsFromBalance, $isActive]) {
            $type = (new AbsenceType())
                ->setCode($code)
                ->setLabel($label)
                ->setDeductsFromBalance($deductsFromBalance)
                ->setIsActive($isActive);

            $manager->persist($type);
            $this->addReference($code, $type);
        }

        $manager->flush();
    }
}
