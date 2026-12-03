<?php

namespace App\Entity;

use App\Repository\LeaveBalanceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Leave balance of one employee, for one absence type and one year (BR-80).
 *
 * Only types that are deducted from the balance get one (BR-74).
 * The remaining days are computed (acquired - taken), never stored (BR-81).
 */
#[ORM\Entity(repositoryClass: LeaveBalanceRepository::class)]
#[ORM\UniqueConstraint(fields: ['user', 'absenceType', 'year'])]
#[UniqueEntity(fields: ['user', 'absenceType', 'year'], message: 'A balance already exists for this employee, type and year.')]
class LeaveBalance
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?User $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?AbsenceType $absenceType = null;

    #[ORM\Column(type: Types::SMALLINT)]
    #[Assert\Range(min: 2000, max: 2100)]
    #[Assert\NotNull]
    private ?int $year = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    #[Assert\NotNull]
    private ?int $acquired = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    #[Assert\LessThanOrEqual(propertyPath: 'acquired')]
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
    public function getRemaining(): int
    {
        return $this->acquired - $this->taken;
    }
}
