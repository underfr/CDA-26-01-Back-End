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
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\State\MeProvider;
use Symfony\Component\Serializer\Attribute\Groups;
use ApiPlatform\Metadata\ApiProperty;
use App\State\UserPasswordHasherProcessor;
use App\Validator\ValidManager;
use App\State\UserCreateProcessor;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;

/**
 * Application account: employee, manager, HR officer or administrator.
 *
 * Users log in with their email and a hashed password. Their roles decide what
 * they are allowed to do; ROLE_USER (employee) is always granted.
 * A user may report to a manager, who handles their absence requests.
 * Accounts are deactivated rather than deleted, so their absence history is kept.
 *
 * API exposure:
 * - GET /api/me: the current user, for any logged-in user (see MeProvider);
 * - GET, POST and PATCH on /api/users: account management, administrator only.
 *   There is no DELETE operation: an account is deactivated with isActive = false.
 *
 * Serialization groups:
 * - "user:me" and "user:read" decide what is returned, "user:write" what is accepted;
 * - plainPassword is write-only; it is hashed into $password by UserPasswordHasherProcessor;
 * - $password belongs to no group, so it is never returned nor accepted.
 *
 * The manager is always exchanged as an IRI (/api/users/{id}), never as an
 * embedded object, so the management chain is not exposed and no account can
 * be created through it.
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity('email')]
#[ValidManager]
#[ApiResource(
    operations: [
        new Get(
            security: "is_granted('ROLE_ADMIN')",
            openapi: new OpenApiOperation(
                summary: 'Shows a user account (administrator)',
                description: 'Administrator only (403). The password is never returned.',
            ),
        ),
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
        new GetCollection(
            security: "is_granted('ROLE_ADMIN')",
            openapi: new OpenApiOperation(
                summary: 'Lists the user accounts (administrator)',
                description: 'Administrator only (403). `manager` is the IRI of the account\'s manager.',
            ),
        ),
        new Post(
            security: "is_granted('ROLE_ADMIN')",
            validationContext: ['groups' => ['Default', 'user:create']],
            processor: UserCreateProcessor::class,
            openapi: new OpenApiOperation(
                summary: 'Creates a user account (administrator)',
                description: 'Administrator only (403). `plainPassword` is required (8 characters minimum); it is hashed '
                    . 'by the server and never returned. The email must be unique.'
                    . "\n\n`manager`: IRI of an active account with ROLE_MANAGER (see GET /api/users), or null. "
                    . 'An administrator has no manager, nobody is their own manager and the chain cannot loop (422).'
                    . "\n\nThe new account gets its leave balances for the current year: 25 days of paid leave and 10 RTT "
                    . '(none for an administrator).',
            ),
        ),
        new Patch(
            security: "is_granted('ROLE_ADMIN')",
            securityPostDenormalize: "object.getId() != user.getId() or (object.isActive() and 'ROLE_ADMIN' in object.getRoles())",
            securityPostDenormalizeMessage: 'An administrator cannot deactivate their own account or remove their own ROLE_ADMIN.',
            processor: UserPasswordHasherProcessor::class,
            openapi: new OpenApiOperation(
                summary: 'Updates a user account (administrator)',
                description: 'Administrator only (403). Send only the fields to change; `plainPassword` sets a new password. '
                    . 'An account is never deleted: set `isActive` to false and the user can no longer log in. '
                    . 'An administrator cannot deactivate their own account or remove their own ROLE_ADMIN (403). '
                    . 'Same rules as creation for the email and the manager (422).',
            ),
        ),
    ],
    normalizationContext: ['groups' => ['user:read']],
    denormalizationContext: ['groups' => ['user:write']],
)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['user:me', 'user:read'])]

    private ?int $id = null;

    /**
     * Login identifier, unique and stored in lowercase.
     */
    #[Groups(['user:me', 'user:read', 'user:write'])]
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
    #[Groups(['user:me', 'user:read', 'user:write'])]
    #[ApiProperty(example: ['ROLE_MANAGER'])]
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
    #[Groups(['user:write'])]
    #[ApiProperty(example: 'ChangeMe2026')]
    private ?string $plainPassword = null;

    #[ORM\Column(length: 50)]
    #[Assert\Length(max: 50)]
    #[Assert\NotBlank(normalizer: 'trim')] // Rejects whitespace-only values
    #[Groups(['user:me', 'user:read', 'user:write'])]
    private ?string $firstName = null;

    #[ORM\Column(length: 50)]
    #[Assert\Length(max: 50)]
    #[Assert\NotBlank(normalizer: 'trim')] // Rejects whitespace-only values
    #[Groups(['user:me', 'user:read', 'user:write'])]
    private ?string $lastName = null;

    /**
     * False when the account is deactivated (used instead of deleting it).
     */
    #[ORM\Column]
    #[Groups(['user:read', 'user:write'])]
    #[ApiProperty(readable: true)] // the getter is isActive(), which Symfony does not link to this property on its own
    private bool $isActive = true;

    /**
     * Set once in the constructor; there is no setter.
     */
    #[ORM\Column]
    #[Groups(['user:read'])]
    private \DateTimeImmutable $createdAt;

    /**
     * Manager in charge of this user's absence requests.
     * Null when the user has no manager: their requests are then handled by HR.
     */
    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['user:read', 'user:write'])]
    #[ApiProperty(readableLink: false, writableLink: false, openapiContext: ['example' => null])]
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

        return $this->manager->getFirstName() . ' ' . $this->manager->getLastName();
    }
}
