<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\LeaveBalance;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Restricts GET /api/leave_balances to the balances the user may see (API-9):
 * an employee or a manager sees their own balances, HR sees every balance.
 * A manager does not see the balances of their team: only HR manages balances (BR-86).
 */
final class LeaveBalanceCollectionExtension implements QueryCollectionExtensionInterface
{
    public function __construct(private readonly Security $security)
    {
    }

    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        if (LeaveBalance::class !== $resourceClass || $this->security->isGranted('ROLE_HR')) {
            return;
        }

        $rootAlias = $queryBuilder->getRootAliases()[0];
        $currentUser = $queryNameGenerator->generateParameterName('current_user');

        $queryBuilder
            ->andWhere(\sprintf('%s.user = :%s', $rootAlias, $currentUser))
            ->setParameter($currentUser, $this->security->getUser());
    }
}