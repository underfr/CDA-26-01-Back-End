<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Absence;
use App\Enum\AbsenceStatus;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the Absence entity (test plan references: UT-AB-xx).
 */
final class AbsenceTest extends TestCase
{
    #[TestDox('UT-AB-01 A new absence is PENDING and has a creation date')]
    public function testNewAbsenceIsPendingWithCreationDate(): void
    {
        // Arrange
        $before = new \DateTimeImmutable();

        // Act
        $absence = new Absence();
        $after = new \DateTimeImmutable();

        // Assert
        self::assertSame(AbsenceStatus::Pending, $absence->getStatus());
        self::assertGreaterThanOrEqual($before, $absence->getCreatedAt());
        self::assertLessThanOrEqual($after, $absence->getCreatedAt());
    }
}
