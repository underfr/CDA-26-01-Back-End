<?php

namespace App\Tests\Unit\Entity;

use App\Entity\User;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the User entity (test plan references: UT-US-xx).
 */
final class UserTest extends TestCase
{
    #[TestDox('UT-US-01 A new user is active and has a creation date')]
    public function testNewUserIsActiveWithCreationDate(): void
    {
        // Arrange
        $before = new \DateTimeImmutable();

        // Act
        $user = new User();
        $after = new \DateTimeImmutable();

        // Assert
        self::assertTrue($user->isActive());
        self::assertGreaterThanOrEqual($before, $user->getCreatedAt());
        self::assertLessThanOrEqual($after, $user->getCreatedAt());
    }

    #[TestDox('UT-US-02 A user without roles gets ROLE_USER')]
    public function testUserWithoutRolesGetsRoleUser(): void
    {
        // Arrange
        $user = new User();

        // Act
        $roles = $user->getRoles();

        // Assert
        self::assertSame(['ROLE_USER'], $roles);
    }
}
