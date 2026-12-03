<?php

namespace App\Tests\Unit\Validator;

use App\Entity\User;
use App\Validator\ValidManager;
use App\Validator\ValidManagerValidator;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

/**
 * Unit tests for ValidManagerValidator (SEC-5).
 *
 * Test plan references: UT-MG-01 to UT-MG-08 (docs/test-plan.md).
 * ConstraintValidatorTestCase provides a fake validation context and records
 * the violations, so the validator is tested without the container.
 *
 * @extends ConstraintValidatorTestCase<ValidManagerValidator>
 */
final class ValidManagerValidatorTest extends ConstraintValidatorTestCase
{
    protected function createValidator(): ConstraintValidatorInterface
    {
        return new ValidManagerValidator();
    }

    #[TestDox('UT-MG-01 An active manager with ROLE_MANAGER is valid')]
    public function testActiveManagerIsValid(): void
    {
        // Arrange
        $user = $this->user()->setManager($this->user(['ROLE_MANAGER']));

        // Act
        $this->validator->validate($user, new ValidManager());

        // Assert
        $this->assertNoViolation();
    }

    #[TestDox('UT-MG-02 A user without a manager is valid')]
    public function testNoManagerIsValid(): void
    {
        // Act
        $this->validator->validate($this->user(), new ValidManager());

        // Assert
        $this->assertNoViolation();
    }

    #[TestDox('UT-MG-03 A deactivated manager is refused')]
    public function testInactiveManagerIsRefused(): void
    {
        // Arrange
        $constraint = new ValidManager();
        $user = $this->user()->setManager($this->user(['ROLE_MANAGER'])->setIsActive(false));

        // Act
        $this->validator->validate($user, $constraint);

        // Assert
        $this->buildViolation($constraint->inactiveManagerMessage)->atPath('property.path.manager')->assertRaised();
    }

    #[TestDox('UT-MG-04 A manager without ROLE_MANAGER is refused')]
    public function testManagerWithoutRoleIsRefused(): void
    {
        // Arrange
        $constraint = new ValidManager();
        $user = $this->user()->setManager($this->user(['ROLE_HR']));

        // Act
        $this->validator->validate($user, $constraint);

        // Assert
        $this->buildViolation($constraint->notAManagerMessage)->atPath('property.path.manager')->assertRaised();
    }

    #[TestDox('UT-MG-05 A user cannot be their own manager')]
    public function testOwnManagerIsRefused(): void
    {
        // Arrange
        $constraint = new ValidManager();
        $user = $this->user(['ROLE_MANAGER']);
        $user->setManager($user);

        // Act
        $this->validator->validate($user, $constraint);

        // Assert
        $this->buildViolation($constraint->ownManagerMessage)->atPath('property.path.manager')->assertRaised();
    }

    #[TestDox('UT-MG-06 A direct loop is refused')]
    public function testDirectLoopIsRefused(): void
    {
        // Arrange: B manages A, then A is assigned as B's manager
        $constraint = new ValidManager();
        $a = $this->user(['ROLE_MANAGER']);
        $b = $this->user(['ROLE_MANAGER']);
        $a->setManager($b);
        $b->setManager($a);

        // Act
        $this->validator->validate($b, $constraint);

        // Assert
        $this->buildViolation($constraint->loopMessage)->atPath('property.path.manager')->assertRaised();
    }

    #[TestDox('UT-MG-07 An indirect loop is refused')]
    public function testIndirectLoopIsRefused(): void
    {
        // Arrange: B manages A, C manages B, then A is assigned as C's manager
        $constraint = new ValidManager();
        $a = $this->user(['ROLE_MANAGER']);
        $b = $this->user(['ROLE_MANAGER']);
        $c = $this->user(['ROLE_MANAGER']);
        $a->setManager($b);
        $b->setManager($c);
        $c->setManager($a);

        // Act
        $this->validator->validate($c, $constraint);

        // Assert
        $this->buildViolation($constraint->loopMessage)->atPath('property.path.manager')->assertRaised();
    }

    #[TestDox('UT-MG-08 An administrator cannot have a manager')]
    public function testAdministratorWithManagerIsRefused(): void
    {
        // Arrange
        $constraint = new ValidManager();
        $user = $this->user(['ROLE_ADMIN'])->setManager($this->user(['ROLE_MANAGER']));

        // Act
        $this->validator->validate($user, $constraint);

        // Assert
        $this->buildViolation($constraint->adminMessage)->atPath('property.path.manager')->assertRaised();
    }

    /**
     * @param list<string> $roles
     */
    private function user(array $roles = []): User
    {
        return (new User())->setRoles($roles);
    }
}