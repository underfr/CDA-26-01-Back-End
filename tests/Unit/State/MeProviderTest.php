<?php

namespace App\Tests\Unit\State;

use ApiPlatform\Metadata\Get;
use App\Entity\User;
use App\State\MeProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Unit tests for the MeProvider behind GET /api/me (API-0).
 *
 * Test plan references: UT-ME-01 and UT-ME-02 (docs/test-plan.md).
 * The Security service is replaced by a stub, so no kernel or token is needed.
 */
final class MeProviderTest extends TestCase
{
    #[TestDox('UT-ME-01 The provider returns the authenticated user')]
    public function testProvideReturnsAuthenticatedUser(): void
    {
        // Arrange
        $user = new User();
        $security = self::createStub(Security::class);
        $security->method('getUser')->willReturn($user);
        $provider = new MeProvider($security);

        // Act
        $result = $provider->provide(new Get());

        // Assert
        self::assertSame($user, $result);
    }

    #[TestDox('UT-ME-02 The provider denies access when no user is authenticated')]
    public function testProvideDeniesAccessWithoutAuthenticatedUser(): void
    {
        // Arrange
        $security = self::createStub(Security::class);
        $security->method('getUser')->willReturn(null);
        $provider = new MeProvider($security);

        // Assert
        $this->expectException(AccessDeniedException::class);

        // Act
        $provider->provide(new Get());
    }
}