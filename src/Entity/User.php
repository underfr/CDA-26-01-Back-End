<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\State\MeProvider;
use Symfony\Component\Serializer\Attribute\Groups;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
/**
 * Application account: employee, manager, HR officer or administrator.
 *
 * Users log in with their email and a hashed password. Their roles decide what
 * they are allowed to do; ROLE_USER (employee) is always granted.
 * A user may report to a manager, who handles their absence requests.
 * Accounts are deactivated rather than deleted, so their absence history is kept.
 *
 * API exposure: only GET /api/me (the current user, see MeProvider).
 * Serialized fields belong to the "user:me" group; the password and plainPassword
 * are never part of any read group, so they never appear in a response.
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity('email')]
#[Assert\Expression('this.getManager() !== this', message: 'A user cannot be their own manager.')]
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/me',
            security: "is_granted('IS_AUTHENTICATED_FULLY')",
            normalizationContext: ['groups' => ['user:me']],
            provider: MeProvider::class,
            openapi: new OpenApiOperation(
                summary: "Returns the logged-in user's profile",
                description: "Called by the front end right after login: name, roles and manager's name. Never returns the password.",
            ),
        ),
    ],
)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['user:me'])]
    private ?int $id = null;

    /**
     * Login identifier, unique and stored in lowercase.
     */
    #[Groups(['user:me'])]
    #[ORM\Column(length: 180)]
    #[Assert\Email]
    #[Assert\NotBlank]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    /**
     * @var list<string> Roles granted on top of ROLE_USER (ROLE_MANAGER, ROLE_HR, ROLE_ADMIN)
     */
    #[ORM\Column]
    #[Assert\Choice(choices: [
        'ROLE_USER',
        'ROLE_ADMIN',
        'ROLE_MANAGER',
        'ROLE_HR'
    ], multiple: true)]
    #[Groups(['user:me'])]
    private array $roles = [];

    /**
     * @var string|null The hashed password, never the plain one
     */
    #[ORM\Column]
    private ?string $password = null;

    /**
     * Plain password sent by the client. Not persisted (no ORM column):
     * it is hashed into $password, then cleared.
     * Required on creation only (validation group "user:create").
     */
    #[Assert\NotBlank(groups: ['user:create'])]
    #[Assert\Length(min: 8)]
    private ?string $plainPassword = null;

    #[ORM\Column(length: 50)]
    #[Assert\Length(max: 50)]
    #[Assert\NotBlank(normalizer: 'trim')] // Rejects whitespace-only values
    #[Groups(['user:me'])]
    private ?string $firstName = null;

    #[ORM\Column(length: 50)]
    #[Assert\Length(max: 50)]
    #[Assert\NotBlank(normalizer: 'trim')] // Rejects whitespace-only values
    #[Groups(['user:me'])]
    private ?string $lastName = null;

    /**
     * False when the account is deactivated (used instead of deleting it).
     */
    #[ORM\Column]
    private bool $isActive = true;

    /**
     * Set once in the constructor; there is no setter.
     */
    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /**
     * Manager in charge of this user's absence requests.
     * Null when the user has no manager: their requests are then handled by HR.
     */
    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?self $manager = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    /**
     * Trims and lowercases the email so that uniqueness is case-insensitive.
     */
    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

        /**
     * Also used by the serializer for GET /api/me, so the response always
     * contains ROLE_USER even when the stored roles are empty.
     *
     * @see UserInterface
     *
     * @return list<string> The stored roles plus ROLE_USER, without duplicates
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';
        return array_values(array_unique($roles));
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    /**
     * @param string $password An already hashed password
     */
    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash('crc32c', $this->password ?? '');

        return $data;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    /**
     * @param string|null $plainPassword Pass null to clear it once it has been hashed
     */
    public function setPlainPassword(?string $plainPassword): static
    {
        $this->plainPassword = $plainPassword;
        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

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

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getManager(): ?self
    {
        return $this->manager;
    }

    public function setManager(?self $manager): static
    {
        $this->manager = $manager;

        return $this;
    }

        /**
     * Manager's full name, exposed in GET /api/me instead of the manager itself.
     *
     * Serializing $manager directly would expose the whole management chain
     * (each manager's email, roles and own manager). The front end only needs a name.
     *
     * @return string|null "First Last", or null when the user has no manager
     */
    #[Groups(['user:me'])]
    public function getManagerName(): ?string
    {
        if (null === $this->manager) {
            return null;
        }

        return $this->manager->getFirstName().' '.$this->manager->getLastName();
    }
}
