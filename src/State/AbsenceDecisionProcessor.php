<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\DecisionInput;
use App\Entity\Absence;
use App\Entity\User;
use App\Service\DecisionService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * POST /api/absences/{id}/decision: the logged-in manager or HR officer decides (BR-38),
 * DecisionService applies the rules, and the updated request is returned.
 *
 * @implements ProcessorInterface<DecisionInput, Absence>
 */
final class AbsenceDecisionProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DecisionService $decisionService,
        private readonly Security $security,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Absence
    {
        // The request loaded from {id}; $data is the DecisionInput sent by the client
        $absence = $context['request']->attributes->get('read_data');
        $decidedBy = $this->security->getUser();
        \assert($absence instanceof Absence && $decidedBy instanceof User);

        $this->decisionService->decide($absence, $decidedBy, $data->outcome, $data->comment);
        $this->entityManager->flush();

        return $absence;
    }
}
