<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Absence;
use App\Enum\AbsenceStatus;
use App\Service\AbsenceStatusTransition;
use App\Service\LeaveBalanceService;
use Doctrine\ORM\EntityManagerInterface;

/**
 * POST /api/absences/{id}/cancel: the voter has already checked who may cancel (BR-04, BR-05),
 * the transition service checks the current status (BR-06, 422 if the request is final).
 * Cancelling an approved request gives its days back to the leave balance (BR-84).
 *
 * @implements ProcessorInterface<Absence, Absence>
 */
final class AbsenceCancelProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly AbsenceStatusTransition $statusTransition,
        private readonly EntityManagerInterface $entityManager,
        private readonly LeaveBalanceService $leaveBalanceService,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Absence
    {
        // No request body (input: false): $data is the request loaded from {id}
        \assert($data instanceof Absence);

        // Only an approved request was deducted: read the status before it becomes CANCELLED
        $wasApproved = AbsenceStatus::Approved === $data->getStatus();

        $this->statusTransition->apply($data, AbsenceStatus::Cancelled);

        if ($wasApproved) {
            $this->leaveBalanceService->credit($data);
        }

        $this->entityManager->flush();

        return $data;
    }
}