<?php

namespace App\Tests\Unit\State;

use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\User;
use App\State\UserPasswordHasherProcessor;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Unit tests for UserPasswordHasherProcessor (SEC-5).
 *
 * Test plan references: UT-PW-01 to UT-PW-04 (docs/test-plan.md).
 * The password hasher and the Doctrine persist processor are replaced by test
 * doubles, so no database and no real hashing are needed.
 */
final class UserPasswordHasherProcessorTest extends TestCase
{
    #[TestDox('UT-PW-01 The plain password is hashed into the password')]
    public function testPlainPasswordIsHashed(): void
    {
        // Arrange
        $user = (new User())->setPlainPassword('Secret123');
        $hasher = $this->createMock(UserPasswordHasherInterface::class);
        $processor = new UserPasswordHasherProcessor($this->persistProcessor(), $hasher);

        // Assert (the hasher is checked when it is called)
        $hasher->expects(self::once())
            ->method('hashPassword')
            ->with($user, 'Secret123')
            ->willReturn('hashed-password');

        // Act
        $processor->process($user, new Post());

        // Assert
        self::assertSame('hashed-password', $user->getPassword());
    }

    #[TestDox('UT-PW-02 The plain password is cleared after hashing')]
    public function testPlainPasswordIsClearedAfterHashing(): void
    {
        // Arrange
        $user = (new User())->setPlainPassword('Secret123');
        $hasher = self::createStub(UserPasswordHasherInterface::class);
        $hasher->method('hashPassword')->willReturn('hashed-password');
        $processor = new UserPasswordHasherProcessor($this->persistProcessor(), $hasher);

        // Act
        $processor->process($user, new Post());

        // Assert
        self::assertNull($user->getPlainPassword());
    }

    #[TestDox('UT-PW-03 Without a plain password, the hasher is not called and the password is kept')]
    public function testUpdateWithoutPlainPasswordKeepsPassword(): void
    {
        // Arrange
        $user = (new User())->setPassword('existing-hash');
        $hasher = $this->createMock(UserPasswordHasherInterface::class);
        $processor = new UserPasswordHasherProcessor($this->persistProcessor(), $hasher);

        // Assert (the hasher must never be called)
        $hasher->expects(self::never())->method('hashPassword');

        // Act
        $processor->process($user, new Post());

        // Assert
        self::assertSame('existing-hash', $user->getPassword());
    }

    #[TestDox('UT-PW-04 The user is handed over to the persist processor')]
    public function testUserIsHandedOverToPersistProcessor(): void
    {
        // Arrange
        $user = new User();
        $operation = new Post();
        $persistProcessor = $this->createMock(ProcessorInterface::class);
        $processor = new UserPasswordHasherProcessor($persistProcessor, self::createStub(UserPasswordHasherInterface::class));

        // Assert (the persist processor is checked when it is called)
        $persistProcessor->expects(self::once())
            ->method('process')
            ->with($user, $operation, [], [])
            ->willReturn($user);

        // Act
        $result = $processor->process($user, $operation);

        // Assert
        self::assertSame($user, $result);
    }

    /**
     * Stands in for the Doctrine persist processor: returns the user it receives, like the real one.
     */
    private function persistProcessor(): ProcessorInterface
    {
        $persistProcessor = self::createStub(ProcessorInterface::class);
        $persistProcessor->method('process')->willReturnArgument(0);

        return $persistProcessor;
    }
}