<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Hashes the plain password before saving a user, for POST and PATCH on /api/users (SEC-5).
 *
 * The client sends "plainPassword"; it is never stored. This processor hashes it
 * into $password, clears it, then hands the user over to the Doctrine persist
 * processor, which saves it.
 *
 * When no plainPassword is sent (for example a PATCH that only changes roles or
 * isActive), the existing hash is kept: the administrator does not have to
 * retype a password to edit an account.
 *
 * @implements ProcessorInterface<User, User>
 */
final class UserPasswordHasherProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): User
    {
        \assert($data instanceof User); // guaranteed: this processor is only used on User operations

        if (null !== $data->getPlainPassword()) {
            $data->setPassword($this->passwordHasher->hashPassword($data, $data->getPlainPassword()));

            // To avoid leaving sensitive data like the plain password in memory or logs, we clear it after hashing.
            $data->setPlainPassword(null);
        }

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
