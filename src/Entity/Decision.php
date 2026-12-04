<?php

namespace App\Entity;

use App\Enum\DecisionOutcome;
use App\Repository\DecisionRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Attribute\Groups;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;

/**
 * Approval or rejection of an absence request by a manager or HR.
 *
 * Immutable (BR-39): everything is set in the constructor and there are no setters.
 * The author and the date are set by the server (BR-38).
 */
#[ORM\Entity(repositoryClass: DecisionRepository::class)]
#[ApiResource(
    operations: [
        // History of a request, oldest first (BR-40), for whoever may see the request (ABSENCE_VIEW)
        new GetCollection(
            uriTemplate: '/absences/{absenceId}/decisions',
            uriVariables: [
                'absenceId' => new Link(
                    fromClass: Absence::class,
                    toProperty: 'absence',
                    security: "is_granted('ABSENCE_VIEW', absence)",
                ),
            ],
            order: ['decidedAt' => 'ASC'],
            paginationEnabled: false,
            openapi: new OpenApiOperation(
                summary: 'Lists the decisions taken on a request',
                description: "Oldest first. Same access as the request: the author, the author's manager and HR "
                .'(403 otherwise).',
                responses: [404 => new OpenApiResponse('Unknown request')],
            ),
        ),
    ],
    normalizationContext: ['groups' => ['decision:read']],
)]
class Decision
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'decisions')]
    #[ORM\JoinColumn(nullable: false)]
    private Absence $absence;

    /**
     * Manager or HR officer who made the decision.
     */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $decidedBy;

    #[ORM\Column(length: 20, enumType: DecisionOutcome::class)]
    #[Groups(['absence:read', 'decision:read'])]
    private DecisionOutcome $outcome;

    /**
     * Required when the request is rejected (BR-37, checked by the decision service).
     */
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    #[Groups(['absence:read', 'decision:read'])]
    private ?string $comment;

    #[ORM\Column]
    #[Groups(['absence:read', 'decision:read'])]
    private \DateTimeImmutable $decidedAt;

    public function __construct(Absence $absence, User $decidedBy, DecisionOutcome $outcome, \DateTimeImmutable $decidedAt, ?string $comment = null)
    {
        $this->absence = $absence;
        $this->decidedBy = $decidedBy;
        $this->outcome = $outcome;
        $this->decidedAt = $decidedAt;
        $this->comment = $comment;
        $absence->addDecision($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAbsence(): Absence
    {
        return $this->absence;
    }

    public function getDecidedBy(): User
    {
        return $this->decidedBy;
    }

    public function getOutcome(): DecisionOutcome
    {
        return $this->outcome;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function getDecidedAt(): \DateTimeImmutable
    {
        return $this->decidedAt;
    }

    /**
     * Name of the manager or HR officer who decided, without exposing their account.
     *
     * @return string "First Last"
     */
    #[Groups(['decision:read'])]
    public function getDecidedByName(): string
    {
        return $this->decidedBy->getFirstName().' '.$this->decidedBy->getLastName();
    }
}
