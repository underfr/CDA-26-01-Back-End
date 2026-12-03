<?php

namespace App\Command;

use App\Repository\UserRepository;
use App\Service\LeaveBalanceAllocator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Opens a new leave year: creates the missing balances of every active account (BR-87, AS-12).
 *
 * Run once a year, for example: php bin/console app:leave-balance:open-year 2027
 * Running it again is harmless: existing balances are never overwritten.
 */
#[AsCommand(
    name: 'app:leave-balance:open-year',
    description: 'Creates the leave balances of every active account for a year',
)]
final class LeaveBalanceOpenYearCommand
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly LeaveBalanceAllocator $leaveBalanceAllocator,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'The year to open, for example 2027')] int $year,
    ): int {
        if ($year < 2000 || $year > 2100) {
            $io->error('The year must be between 2000 and 2100.');

            return Command::INVALID;
        }

        $users = $this->userRepository->findBy(['isActive' => true]);

        $created = 0;
        foreach ($users as $user) {
            $created += $this->leaveBalanceAllocator->allocate($user, $year);
        }

        $this->entityManager->flush();

        $io->success(\sprintf('%d leave balance(s) created for %d (%d active account(s) checked).', $created, $year, \count($users)));

        return Command::SUCCESS;
    }
}