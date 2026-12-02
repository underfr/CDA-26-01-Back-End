<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Absence;
use App\Enum\AbsenceStatus;
use App\Service\AbsenceStatusTransition;
use Doctrine\ORM\EntityManagerInterface;

/**
 * POST /api/absences/{id}/cancel: the voter has already checked who may cancel (BR-04, BR-05),
 * the transition service checks the current status (BR-06, 422 if the request is final).
 *
 * @implements ProcessorInterface<Absence, Absence>
 */
final class AbsenceCancelProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly AbsenceStatusTransition $statusTransition,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Absence
    {
        // No request body (input: false): $data is the request loaded from {id}
        \assert($data instanceof Absence);

        $this->statusTransition->apply($data, AbsenceStatus::Cancelled);
        $this->entityManager->flush();

        return $data;
    }
}
