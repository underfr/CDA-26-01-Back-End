<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Demo accounts, named after the test plan team (E1, M1, HR1, ADM...).
 * Each account is referenced by that name and logs in with "<name>@example.com".
 */
class UserFixtures extends Fixture
{
    public const PASSWORD = 'password';

    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        // Hashing is slow on purpose: hash once, every demo account shares the password
        $hashedPassword = $this->passwordHasher->hashPassword(new User(), self::PASSWORD);

        // name => [first name, last name, roles, manager, active]. Managers come before their team.
        $accounts = [
            'ADM' => ['Alice', 'Martin', ['ROLE_ADMIN'], null, true],
            'HR1' => ['Hugo', 'Bernard', ['ROLE_HR'], null, true],
            'HR2' => ['Hélène', 'Petit', ['ROLE_HR'], null, true],
            'M2' => ['Marc', 'Durand', ['ROLE_MANAGER'], null, true],
            'M1' => ['Manon', 'Leroy', ['ROLE_MANAGER'], 'M2', true],
            'E1' => ['Emma', 'Moreau', [], 'M1', true],
            'E2' => ['Enzo', 'Simon', [], 'M1', true],
            'E3' => ['Eva', 'Laurent', [], 'M2', true],
            'E4' => ['Ethan', 'Michel', [], 'M2', true],
            'E5' => ['Elsa', 'Garcia', [], 'M2', false], // deactivated: cannot log in (BR-65, FT-03)
        ];

        foreach ($accounts as $name => [$firstName, $lastName, $roles, $managerName, $isActive]) {
            $user = (new User())
                ->setEmail(strtolower($name).'@example.com')
                ->setFirstName($firstName)
                ->setLastName($lastName)
                ->setRoles($roles)
                ->setPassword($hashedPassword)
                ->setIsActive($isActive)
                ->setManager(null === $managerName ? null : $this->getReference($managerName, User::class));

            $manager->persist($user);
            $this->addReference($name, $user);
        }

        $manager->flush();
    }
}
