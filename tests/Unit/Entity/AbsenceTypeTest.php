<?php

namespace App\Tests\Unit\Entity;

use App\Entity\AbsenceType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Validation rules of the AbsenceType entity (test plan references: UT-AT-xx).
 *
 * validateProperty() checks one property's constraints only, so the class-level
 * UniqueEntity constraint (which needs the database) is not run here.
 */
final class AbsenceTypeTest extends TestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
    }

    #[TestDox('UT-AT-01 An uppercase code with digits and underscores is valid')]
    public function testUppercaseCodeIsValid(): void
    {
        // Arrange
        $type = (new AbsenceType())->setCode('PAID_LEAVE_2');

        // Act
        $violations = $this->validator->validateProperty($type, 'code');

        // Assert
        self::assertCount(0, $violations);
    }

    #[TestDox('UT-AT-02 A code that is not uppercase letters, digits and underscores is rejected: $code')]
    #[DataProvider('invalidCodes')]
    public function testInvalidCodeIsRejected(string $code): void
    {
        // Arrange
        $type = (new AbsenceType())->setCode($code);

        // Act
        $violations = $this->validator->validateProperty($type, 'code');

        // Assert
        self::assertGreaterThan(0, \count($violations));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCodes(): iterable
    {
        yield 'lowercase with a space (FT-23)' => ['paid leave'];
        yield 'lowercase' => ['rtt'];
        yield 'starts with a digit' => ['2_DAYS'];
        yield 'empty' => [''];
        yield 'longer than 20 characters' => [str_repeat('A', 21)];
    }

    #[TestDox('UT-AT-03 A label made of spaces only is rejected')]
    public function testBlankLabelIsRejected(): void
    {
        // Arrange
        $type = (new AbsenceType())->setLabel('   ');

        // Act
        $violations = $this->validator->validateProperty($type, 'label');

        // Assert
        self::assertCount(1, $violations);
    }
}
