<?php

namespace App\Entity;

use App\Repository\AbsenceTypeRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;

/**
 * Kind of absence an employee can request (paid leave, RTT, sick leave...).
 *
 * Managed by HR. A type that is in use is deactivated rather than deleted,
 * and only active types can be chosen for a new request.
 */
#[ORM\Entity(repositoryClass: AbsenceTypeRepository::class)]
#[UniqueEntity("code")]
#[ApiResource(operations: [new Get(), new GetCollection()])]
class AbsenceType
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Short unique identifier, e.g. "PAID_LEAVE".
     */
    #[ORM\Column(length: 20, unique: true)]
    #[Assert\Length(max: 20)]
    #[Assert\NotBlank]
    private ?string $code = null;

    /**
     * Name shown to users, e.g. "Paid leave".
     */
    #[ORM\Column(length: 100)]
    #[Assert\Length(max: 100)]
    #[Assert\NotBlank]
    private ?string $label = null;

    /**
     * Whether approved requests of this type are deducted from the leave balance.
     */
    #[ORM\Column]
    private bool $deductsFromBalance = false;

    /**
     * False when the type can no longer be chosen for new requests.
     */
    #[ORM\Column]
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
