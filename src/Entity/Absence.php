<?php

namespace App\Entity;

use App\Enum\AbsenceStatus;
use App\Repository\AbsenceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use App\State\AbsenceSubmitProcessor;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Doctrine\Orm\Filter\IriFilter;
use ApiPlatform\Doctrine\Orm\Filter\SortFilter;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\Dto\DecisionInput;
use App\State\AbsenceDecisionProcessor;
use App\State\AbsenceCancelProcessor;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
/**
 * Absence request submitted by an employee.
 *
 * Created as PENDING (BR-01). Its status only changes through the status
 * transition service (BR-08). A request is never deleted, it is cancelled.
 */
#[ORM\Entity(repositoryClass: AbsenceRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            security: "is_granted('ROLE_USER') and not is_granted('ROLE_ADMIN')",
            order: ['startDate' => 'DESC'],
            openapi: new OpenApiOperation(
                summary: 'Lists the absence requests the user may see',
                description: "Employee: their own requests. Manager: their own and their team's. HR: every request. "
                ."Administrator: 403.\n\nNewest first. `?employee={id}` keeps one person's requests.",
            ),
            parameters: [
                // ?employee={id}: only that person's requests, within what the user may see ("My requests")
                'employee' => new QueryParameter(filter: new ExactFilter()),
                'status' => new QueryParameter(filter: new ExactFilter()),
                'absenceType' => new QueryParameter(filter: new IriFilter()),
                'startDate' => new QueryParameter(filter: new DateFilter()),
                'endDate' => new QueryParameter(filter: new DateFilter()),
                'order[:property]' => new QueryParameter(filter: new SortFilter(), properties: ['startDate', 'createdAt']),
            ],
        ),
        new Get(
            security: "is_granted('ABSENCE_VIEW', object)",
            openapi: new OpenApiOperation(
                summary: 'Shows an absence request',
                description: "Allowed for the author, the author's manager and HR; 403 for anyone else.",
            ),
        ),
        new Post(
            security: "is_granted('ROLE_USER') and not is_granted('ROLE_ADMIN')",
            processor: AbsenceSubmitProcessor::class,
            openapi: new OpenApiOperation(
                summary: 'Submits an absence request',
                description: 'The author is the logged-in user and the request starts as PENDING; '
                .'the number of working days is computed by the server. Administrator: 403.'
                ."\n\n422 when a field is invalid (`violations`) or a business rule is broken: start date in the past, "
                .'end date before start date, inactive type, no working day, overlap with a pending or approved request.',
            ),
        ),
        new Post(
            uriTemplate: '/absences/{id}/decision',
            read: true,
            throwOnNotFound: true,
            security: "is_granted('ABSENCE_DECIDE', object)",
            input: DecisionInput::class,
            denormalizationContext: ['groups' => ['decision:write']],
            processor: AbsenceDecisionProcessor::class,
            openapi: new OpenApiOperation(
                summary: 'Approves or rejects a pending request',
                description: "Allowed for the author's manager and HR, never on one's own request (403). "
                .'A comment is required to reject (422). Returns the updated request.',
                responses: [
                    404 => new OpenApiResponse('Unknown request'),
                    409 => new OpenApiResponse('The request has already been processed'),
                ],
            ),
        ),
        new Post(
            uriTemplate: '/absences/{id}/cancel',
            status: 200,
            read: true,
            throwOnNotFound: true,
            input: false,
            security: "is_granted('ABSENCE_CANCEL', object)",
            processor: AbsenceCancelProcessor::class,
            openapi: new OpenApiOperation(
                summary: 'Cancels a request',
                description: 'The author cancels their request unless it is approved; HR cancels any request (403 otherwise). '
                .'422 when the request is already rejected or cancelled. No request body.',
                responses: [404 => new OpenApiResponse('Unknown request')],
            ),
        ),
    ],
    normalizationContext: ['groups' => ['absence:read']],
    denormalizationContext: ['groups' => ['absence:write']],
)]
class Absence
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['absence:read'])]
    private ?int $id = null;

    /**
     * Author of the request: always the logged-in user, set by the server (BR-10).
     */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $employee = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['absence:read', 'absence:write'])]
    #[ApiProperty(example: '/api/absence_types/1')]
    private ?AbsenceType $absenceType = null;

    /**
     * First day of the absence, inclusive.
     */
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    #[Groups(['absence:read', 'absence:write'])]
    #[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    #[ApiProperty(example: '2027-02-08', openapiContext: ['format' => 'date'])]
    private ?\DateTimeImmutable $startDate = null;

    /**
     * Last day of the absence, inclusive. Cannot be before the start date (BR-12).
     */
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    #[Assert\GreaterThanOrEqual(propertyPath: 'startDate', message: 'The end date cannot be before the start date.')]
    #[Groups(['absence:read', 'absence:write'])]
    #[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    #[ApiProperty(example: '2027-02-09', openapiContext: ['format' => 'date'])]
    private ?\DateTimeImmutable $endDate = null;

    /**
     * Number of working days, computed by the server (BR-16). Whole days only (AS-02).
     */
    #[ORM\Column]
    #[Groups(['absence:read'])]
    private ?int $daysCount = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    #[Groups(['absence:read', 'absence:write'])]
    #[ApiProperty(example: 'Winter holidays')]
    private ?string $comment = null;

    #[ORM\Column(length: 20, enumType: AbsenceStatus::class)]
    #[Groups(['absence:read'])]
    private AbsenceStatus $status = AbsenceStatus::Pending;

    /**
     * Set once in the constructor; there is no setter.
     */
    #[ORM\Column]
    #[Groups(['absence:read'])]
    private \DateTimeImmutable $createdAt;

    /**
     * Date of the last status change. Null until the request is processed.
     */
    #[ORM\Column(nullable: true)]
    #[Groups(['absence:read'])]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * Decision history, oldest first.
     *
     * @var Collection<int, Decision>
     */
    #[ORM\OneToMany(targetEntity: Decision::class, mappedBy: 'absence')]
    #[ORM\OrderBy(['decidedAt' => 'ASC'])]
    private Collection $decisions;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->decisions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmployee(): ?User
    {
        return $this->employee;
    }

    public function setEmployee(User $employee): static
    {
        $this->employee = $employee;

        return $this;
    }

    public function getAbsenceType(): ?AbsenceType
    {
        return $this->absenceType;
    }

    public function setAbsenceType(AbsenceType $absenceType): static
    {
        $this->absenceType = $absenceType;

        return $this;
    }

    public function getStartDate(): ?\DateTimeImmutable
    {
        return $this->startDate;
    }

    public function setStartDate(\DateTimeImmutable $startDate): static
    {
        $this->startDate = $startDate;

        return $this;
    }

    public function getEndDate(): ?\DateTimeImmutable
    {
        return $this->endDate;
    }

    public function setEndDate(\DateTimeImmutable $endDate): static
    {
        $this->endDate = $endDate;

        return $this;
    }

    public function getDaysCount(): ?int
    {
        return $this->daysCount;
    }

    public function setDaysCount(int $daysCount): static
    {
        $this->daysCount = $daysCount;

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): static
    {
        $this->comment = $comment;

        return $this;
    }

    public function getStatus(): AbsenceStatus
    {
        return $this->status;
    }

    /**
     * Only AbsenceStatusTransition calls this (BR-08): it checks the transition and gives the date.
     */
    public function setStatus(AbsenceStatus $status, \DateTimeImmutable $changedAt): static
    {
        $this->status = $status;
        $this->updatedAt = $changedAt;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @return Collection<int, Decision>
     */
    public function getDecisions(): Collection
    {
        return $this->decisions;
    }

    /**
     * Id of the author, so the front end can tell its own requests from its team's.
     * The User resource only exposes /api/me, so the employee is not serialized as an object.
     */
    #[Groups(['absence:read'])]
    public function getEmployeeId(): ?int
    {
        return $this->employee?->getId();
    }

    /**
     * Author's name for managers and HR, without exposing their email or roles.
     *
     * @return string|null "First Last", or null before the request is submitted
     */
    #[Groups(['absence:read'])]
    public function getEmployeeName(): ?string
    {
        if (null === $this->employee) {
            return null;
        }

        return $this->employee->getFirstName().' '.$this->employee->getLastName();
    }

    /**
     * Most recent decision, or null while the request has not been processed.
     * Lets the employee see why a request was rejected without loading the whole history.
     */
    #[Groups(['absence:read'])]
    public function getLatestDecision(): ?Decision
    {
        return $this->decisions->last() ?: null;
    }
    /**
     * Called by the Decision constructor to keep both sides of the relation in sync.
     */
    public function addDecision(Decision $decision): static
    {
        $this->decisions->add($decision);

        return $this;
    }
}
