<?php

namespace App\Entity;

use App\Repository\AbsenceTypeRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\TypeInfo\Type\BuiltinType;
use Symfony\Component\TypeInfo\TypeIdentifier;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;

/**
 * Kind of absence an employee can request (paid leave, RTT, sick leave...).
 *
 * Managed by HR. A type that is in use is deactivated rather than deleted,
 * and only active types can be chosen for a new request.
 */
#[ORM\Entity(repositoryClass: AbsenceTypeRepository::class)]
#[UniqueEntity("code")]
#[ApiResource(
    operations: [
        // Any logged-in user reads the types; ?isActive=true keeps the ones offered in the request form (BR-73)
        new GetCollection(
            openapi: new OpenApiOperation(
                summary: 'Lists the absence types',
                description: 'Any logged-in user. `?isActive=true` keeps the types that can be requested.',
            ),
            parameters: [
                'isActive' => new QueryParameter(
                    filter: new ExactFilter(),
                    property: 'isActive',
                    nativeType: new BuiltinType(TypeIdentifier::BOOL),
                    castToNativeType: true,
                ),
            ],
        ),
        new Get(openapi: new OpenApiOperation(summary: 'Shows an absence type')),
        // HR only (BR-70). No Delete operation: a type is deactivated, never deleted (BR-72)
        new Post(
            security: "is_granted('ROLE_HR')",
            denormalizationContext: ['groups' => ['absence_type:create', 'absence_type:write']],
            openapi: new OpenApiOperation(
                summary: 'Creates an absence type (HR)',
                description: 'HR only (403). The code is unique and made of uppercase letters, digits and underscores, '
                .'e.g. PAID_LEAVE (422 otherwise); it cannot be changed afterwards.',
            ),
        ),
        new Patch(
            security: "is_granted('ROLE_HR')",
            openapi: new OpenApiOperation(
                summary: 'Updates an absence type (HR)',
                description: 'HR only (403). Changes the label, deductsFromBalance or isActive; the code cannot be changed. '
                .'A type is never deleted: set isActive to false so it is no longer offered.',
            ),
        ),
    ],
    normalizationContext: ['groups' => ['absence_type:read']],
    denormalizationContext: ['groups' => ['absence_type:write']],
)]
class AbsenceType
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['absence_type:read'])]
    private ?int $id = null;

    /**
     * Short unique identifier, e.g. "PAID_LEAVE" (BR-71). Set on creation only: the front end
     * and the payroll export rely on it, while the label may change.
     */
    #[ORM\Column(length: 20, unique: true)]
    #[Assert\Length(max: 20)]
    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^[A-Z][A-Z0-9_]*$/', message: 'The code must contain only uppercase letters, digits and underscores, e.g. PAID_LEAVE.')]
    #[Groups(['absence_type:read', 'absence_type:create'])]
    #[ApiProperty(example: 'REMOTE_TRAINING')]
    private ?string $code = null;

    /**
     * Name shown to users, e.g. "Paid leave".
     */
    #[ORM\Column(length: 100)]
    #[Assert\Length(max: 100)]
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Groups(['absence_type:read', 'absence_type:write'])]
    #[ApiProperty(example: 'Remote training')]
    private ?string $label = null;

    /**
     * Whether approved requests of this type are deducted from the leave balance.
     */
    #[ORM\Column]
    #[Groups(['absence_type:read', 'absence_type:write'])]
    private bool $deductsFromBalance = false;

    /**
     * False when the type can no longer be chosen for new requests.
     */
    #[ORM\Column]
    #[Groups(['absence_type:read', 'absence_type:write'])]
    #[ApiProperty(readable: true)] // read through isActive(): without this, API Platform only sees a property named "active"
    private bool $isActive = true;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function isDeductsFromBalance(): bool
    {
        return $this->deductsFromBalance;
    }

    public function setDeductsFromBalance(bool $deductsFromBalance): static
    {
        $this->deductsFromBalance = $deductsFromBalance;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;

        return $this;
    }
}
