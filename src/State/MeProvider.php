<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Symfony\Bundle\SecurityBundle\Security;
use App\Entity\User;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Provides the current user for GET /api/me (API-0).
 *
 * The URL contains no identifier: the user is the one authenticated by the JWT,
 * so API Platform cannot load it from the database by itself. This provider
 * reads it from the security token instead.
 *
 * @implements ProviderInterface<User>
 */
final class MeProvider implements ProviderInterface
{
    public function __construct(
        private readonly Security $security
    ) {
    }

     /**
     * @throws AccessDeniedException when no App\Entity\User is authenticated
     *                               (defensive: the route already requires a valid token)
     */
    public function provide(
        Operation $operation, 
        array $uriVariables = [], 
        array $context = []
        ): User {
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            throw new AccessDeniedException();
        }

        return $user;
    }
}
