<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Absence;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Restricts GET /api/absences to the requests the user may see, like AbsenceVoter::VIEW:
 * an employee sees their own requests, a manager also those of their team, HR sees everything (BR-51 to BR-53).
 */
final class AbsenceCollectionExtension implements QueryCollectionExtensionInterface
{
    public function __construct(private readonly Security $security)
    {
    }

    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        if (Absence::class !== $resourceClass || $this->security->isGranted('ROLE_HR')) {
            return;
        }

        $rootAlias = $queryBuilder->getRootAliases()[0];
        $employee = $queryNameGenerator->generateJoinAlias('employee');
        $currentUser = $queryNameGenerator->generateParameterName('current_user');

        $queryBuilder
            ->join(\sprintf('%s.employee', $rootAlias), $employee)
            ->andWhere(\sprintf('%1$s = :%2$s OR %1$s.manager = :%2$s', $employee, $currentUser))
            ->setParameter($currentUser, $this->security->getUser());
    }
}
