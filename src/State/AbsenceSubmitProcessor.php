<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Absence;
use App\Entity\User;
use App\Service\AbsenceRequestService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * POST /api/absences: the author is always the logged-in user (BR-10),
 * the business rules are checked by AbsenceRequestService, then Doctrine saves the request.
 *
 * @implements ProcessorInterface<Absence, Absence>
 */
final class AbsenceSubmitProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
        private readonly AbsenceRequestService $absenceRequestService,
        private readonly Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Absence
    {
        $employee = $this->security->getUser();
        \assert($employee instanceof User); // guaranteed by the operation's security

        $this->absenceRequestService->submit($data, $employee);

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
