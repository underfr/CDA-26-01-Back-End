<?php

namespace App\Tests\Unit\Security;

use App\Entity\User;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use App\Security\UserChecker;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\InMemoryUser;

/**
 * Unit tests for the UserChecker: deactivated accounts are blocked (BR-65).
 *
 * Test plan references: UT-US-03 to UT-US-06 (docs/test-plan.md).
 * No test double is needed: UserChecker has no dependency.
 */
final class UserCheckerTest extends TestCase
{
    #[TestDox('UT-US-03 A deactivated user cannot log in')]
    public function testCheckPostAuthRejectsDeactivatedUser(): void
    {
        // Arrange
        $user = new User();
        $user->setIsActive(false);
        $userChecker = new UserChecker();

        // Assert 
        $this->expectException(CustomUserMessageAccountStatusException::class);
        $this->expectExceptionMessageIs('This account is deactivated.');

        // Act
        $userChecker->checkPostAuth($user);
    }
    
    #[TestDox('UT-US-04 An activate user can log in')]
    public function testCheckPostAuthAcceptsActiveUser(): void
    {
        // Arrange
        $user = new User();
        $user->setIsActive(true);
        $userChecker = new UserChecker();

        // Assert
        $this->expectNotToPerformAssertions();

        // Act
        $userChecker->checkPostAuth($user);
    }

    #[TestDox('UT-US-05 A deactivated user is not rejected before the password check')]
    public function testCheckPreAuthDoesNotRejectDeactivatedUser(): void
    {
        // Arrange
        $user = new User();
        $user->setIsActive(false);
        $userChecker = new UserChecker();

        // Assert
        $this->expectNotToPerformAssertions();

        // Act
        $userChecker->checkPreAuth($user);
    }
    #[TestDox('UT-US-06 A user that is not an App\Entity\User is ignored')]
    public function testCheckPostAuthIgnoresOtherUserTypes(): void
    {
        // Arrange
        $user = new InMemoryUser('someone@test.local', null);
        $userChecker = new UserChecker();

        // Assert
        $this->expectNotToPerformAssertions();

        // Act
        $userChecker->checkPostAuth($user);
    }

}