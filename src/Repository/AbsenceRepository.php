<?php

namespace App\Repository;

use App\Entity\Absence;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\User;
use App\Enum\AbsenceStatus;
use Doctrine\DBAL\Types\Types;

/**
 * @extends ServiceEntityRepository<Absence>
 */
class AbsenceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Absence::class);
    }

    /**
     * Requests of the employee, in one of the given statuses, that share at least one day
     * with the period (both ends included). Used to forbid overlapping requests (BR-15).
     *
     * @param list<AbsenceStatus> $statuses
     *
     * @return list<Absence>
     */
    public function findOverlapping(User $employee, \DateTimeImmutable $start, \DateTimeImmutable $end, array $statuses): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.employee = :employee')
            ->andWhere('a.status IN (:statuses)')
            ->andWhere('a.startDate <= :end')
            ->andWhere('a.endDate >= :start')
            ->setParameter('employee', $employee)
            ->setParameter('statuses', $statuses)
            ->setParameter('start', $start, Types::DATE_IMMUTABLE)
            ->setParameter('end', $end, Types::DATE_IMMUTABLE)
            ->getQuery()
            ->getResult();
    }
}
