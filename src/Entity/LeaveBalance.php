<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Repository\LeaveBalanceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\TypeInfo\Type\BuiltinType;
use Symfony\Component\TypeInfo\TypeIdentifier;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Leave balance of one employee, for one absence type and one year (BR-80).
 *
 * Only types that are deducted from the balance get one (BR-74).
 * The remaining days are computed (acquired - taken), never stored (BR-81).
 *
 * API exposure (API-9):
 * - GET: an employee sees their own balances, HR sees every balance (LeaveBalanceCollectionExtension);
 * - PATCH: HR corrects the days acquired only (BR-86); the days taken change only through
 *   approvals and cancellations (LeaveBalanceService).
 * There is no POST or DELETE: balances are created automatically (BR-87, LeaveBalanceAllocator).
 */
#[ORM\Entity(repositoryClass: LeaveBalanceRepository::class)]
#[ORM\UniqueConstraint(fields: ['user', 'absenceType', 'year'])]
#[UniqueEntity(fields: ['user', 'absenceType', 'year'], message: 'A balance already exists for this employee, type and year.')]
#[ApiResource(
    operations: [
        new GetCollection(
            security: "is_granted('ROLE_USER') and not is_granted('ROLE_ADMIN')",
            order: ['year' => 'DESC'],
            parameters: [
                'year' => new QueryParameter(
                    filter: new ExactFilter(),
                    property: 'year',
                    nativeType: new BuiltinType(TypeIdentifier::INT),
                    castToNativeType: true,
                ),
            ],
            openapi: new OpenApiOperation(
                summary: 'Lists leave balances',
                description: 'An employee or a manager gets their own balances, HR gets every balance; the administrator '
                .'gets 403. `?year=2026` keeps one year. `remaining` = `acquired` - `taken`.',
            ),
        ),
        new Get(
            security: "is_granted('ROLE_HR') or object.getUser() === user",
            openapi: new OpenApiOperation(
                summary: 'Shows a leave balance',
                description: 'Its owner or HR (403 otherwise).',
            ),
        ),
        new Patch(
            security: "is_granted('ROLE_HR')",
            denormalizationContext: ['groups' => ['leave_balance:correct']],
            openapi: new OpenApiOperation(
                summary: 'Corrects the days acquired (HR)',
                description: 'HR only (403). Only `acquired` can be changed, and not below the days taken (422). '
                .'Balances are created automatically and never deleted: there is no POST or DELETE (405).',
            ),
        ),
    ],
    normalizationContext: ['groups' => ['leave_balance:read']],
)]
class LeaveBalance
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['leave_balance:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['leave_balance:read'])]
    #[ApiProperty(readableLink: false)]
    private ?User $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['leave_balance:read'])]
    #[ApiProperty(readableLink: false)]
    private ?AbsenceType $absenceType = null;

    #[ORM\Column(type: Types::SMALLINT)]
    #[Assert\Range(min: 2000, max: 2100)]
    #[Assert\NotNull]
    #[Groups(['leave_balance:read'])]
    private ?int $year = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    #[Assert\NotNull]
    #[Groups(['leave_balance:read', 'leave_balance:correct'])]
    private ?int $acquired = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    #[Assert\LessThanOrEqual(propertyPath: 'acquired')]
    #[Groups(['leave_balance:read'])]
    private int $taken = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getAbsenceType(): ?AbsenceType
    {
        return $this->absenceType;
    }

    public function setAbsenceType(?AbsenceType $absenceType): static
    {
        $this->absenceType = $absenceType;

        return $this;
    }

    public function getYear(): ?int
    {
        return $this->year;
    }

    public function setYear(int $year): static
    {
        $this->year = $year;

        return $this;
    }

    public function getAcquired(): ?int
    {
        return $this->acquired;
    }

    public function setAcquired(int $acquired): static
    {
        $this->acquired = $acquired;

        return $this;
    }

    public function getTaken(): int
    {
        return $this->taken;
    }

    public function setTaken(int $taken): static
    {
        $this->taken = $taken;

        return $this;
    }

    /**
     * Days still available: acquired minus taken (BR-81). Computed, never stored.
     */
    #[Groups(['leave_balance:read'])]
    public function getRemaining(): int
    {
        return $this->acquired - $this->taken;
    }
}