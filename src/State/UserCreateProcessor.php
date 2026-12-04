<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\User;
use App\Service\LeaveBalanceAllocator;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * POST /api/users: creates the account, then grants its leave balances for the current year (BR-87).
 *
 * The account is saved first by UserPasswordHasherProcessor (password hashing, SEC-5):
 * the allocator looks for existing balances, which needs a user that is already in the database.
 * If the balances could not be saved, the yearly command app:leave-balance:open-year creates them later.
 *
 * @implements ProcessorInterface<User, User>
 */
final class UserCreateProcessor implements ProcessorInterface
{
    private const TIMEZONE = 'Europe/Paris'; // AS-10

    public function __construct(
        private readonly UserPasswordHasherProcessor $passwordHasherProcessor,
        private readonly LeaveBalanceAllocator $leaveBalanceAllocator,
        private readonly EntityManagerInterface $entityManager,
        private readonly ClockInterface $clock,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): User
    {
        $user = $this->passwordHasherProcessor->process($data, $operation, $uriVariables, $context);

        $year = (int) $this->clock->now()->setTimezone(new \DateTimeZone(self::TIMEZONE))->format('Y');

        // No flush when nothing was created (an administrator gets no balance, BR-19)
        if ($this->leaveBalanceAllocator->allocate($user, $year) > 0) {
            $this->entityManager->flush();
        }

        return $user;
    }
}