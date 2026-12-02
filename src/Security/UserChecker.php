<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Prevents deactivated accounts from using the application (BR-65).
 *
 * Registered on the "login" and "api" firewalls (config/packages/security.yaml):
 * - at login, a deactivated account cannot obtain a JWT;
 * - on every API request, a user deactivated while holding a valid token is rejected.
 *
 * The check runs after the password verification, so that a wrong password never
 * reveals whether an account exists or is deactivated (no account enumeration).
 *
 * @see https://symfony.com/doc/current/security/user_checkers.html
 */
class UserChecker implements UserCheckerInterface
{
    /**
     * Called before the password is verified.
     *
     * Intentionally empty: rejecting a deactivated account here would tell anyone,
     * even without the right password, that the account exists.
     */
    public function checkPreAuth(UserInterface $user): void
    {
    }
    /**
     * Called after the password is verified and before the token is issued.
     *
     * Users that are not an App\Entity\User are ignored, since only our entity
     * knows whether it is active.
     *
     * @throws CustomUserMessageAccountStatusException when the account is deactivated (401)
     */
    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        
        if (!$user instanceof User) {
            return;
        }

        if (!$user->isActive()) {
            throw new CustomUserMessageAccountStatusException('This account is deactivated.');
        }
    }
}