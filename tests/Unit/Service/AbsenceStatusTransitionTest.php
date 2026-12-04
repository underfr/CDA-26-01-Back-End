<?php

namespace App\Tests\Unit\Service;

use App\Entity\Absence;
use App\Enum\AbsenceStatus;
use App\Exception\InvalidStatusTransitionException;
use App\Service\AbsenceStatusTransition;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

/**
 * Unit tests for AbsenceStatusTransition (test plan references: UT-ST-xx).
 */
final class AbsenceStatusTransitionTest extends TestCase
{
    private MockClock $clock;
    private AbsenceStatusTransition $transition;

    protected function setUp(): void
    {
        $this->clock = new MockClock('2026-12-01 10:00:00', 'Europe/Paris');
        $this->transition = new AbsenceStatusTransition($this->clock);
    }

    /**
     * @return iterable<string, array{AbsenceStatus, AbsenceStatus}>
     */
    public static function allowedTransitionProvider(): iterable
    {
        yield 'UT-ST-01 PENDING → APPROVED (approve)' => [AbsenceStatus::Pending, AbsenceStatus::Approved];
        yield 'UT-ST-02 PENDING → REJECTED (reject)' => [AbsenceStatus::Pending, AbsenceStatus::Rejected];
        yield 'UT-ST-03 PENDING → CANCELLED (cancel a pending request)' => [AbsenceStatus::Pending, AbsenceStatus::Cancelled];
        yield 'UT-ST-04 APPROVED → CANCELLED (cancel an approved request)' => [AbsenceStatus::Approved, AbsenceStatus::Cancelled];
    }

    #[DataProvider('allowedTransitionProvider')]
    #[TestDox('$_dataName')]
    public function testAllowedTransitionChangesStatusAndDate(AbsenceStatus $from, AbsenceStatus $to): void
    {
        // Arrange
        $absence = $this->absenceWithStatus($from);

        // Act
        $this->transition->apply($absence, $to);

        // Assert
        self::assertSame($to, $absence->getStatus());
        self::assertEquals($this->clock->now(), $absence->getUpdatedAt());
    }

    /**
     * @return iterable<string, array{AbsenceStatus, AbsenceStatus}>
     */
    public static function forbiddenTransitionProvider(): iterable
    {
        yield 'UT-ST-05 APPROVED → REJECTED is forbidden' => [AbsenceStatus::Approved, AbsenceStatus::Rejected];
        yield 'UT-ST-06 APPROVED → PENDING is forbidden' => [AbsenceStatus::Approved, AbsenceStatus::Pending];
        yield 'UT-ST-07 REJECTED → APPROVED is forbidden' => [AbsenceStatus::Rejected, AbsenceStatus::Approved];
        yield 'UT-ST-07 REJECTED → CANCELLED is forbidden' => [AbsenceStatus::Rejected, AbsenceStatus::Cancelled];
        yield 'UT-ST-07 REJECTED → PENDING is forbidden' => [AbsenceStatus::Rejected, AbsenceStatus::Pending];
        yield 'UT-ST-08 CANCELLED → APPROVED is forbidden' => [AbsenceStatus::Cancelled, AbsenceStatus::Approved];
        yield 'UT-ST-08 CANCELLED → REJECTED is forbidden' => [AbsenceStatus::Cancelled, AbsenceStatus::Rejected];
        yield 'UT-ST-08 CANCELLED → PENDING is forbidden' => [AbsenceStatus::Cancelled, AbsenceStatus::Pending];
        yield 'UT-ST-09 PENDING → PENDING is forbidden' => [AbsenceStatus::Pending, AbsenceStatus::Pending];
        yield 'UT-ST-09 APPROVED → APPROVED is forbidden' => [AbsenceStatus::Approved, AbsenceStatus::Approved];
        yield 'UT-ST-09 REJECTED → REJECTED is forbidden' => [AbsenceStatus::Rejected, AbsenceStatus::Rejected];
        yield 'UT-ST-09 CANCELLED → CANCELLED is forbidden' => [AbsenceStatus::Cancelled, AbsenceStatus::Cancelled];
    }

    #[DataProvider('forbiddenTransitionProvider')]
    #[TestDox('$_dataName')]
    public function testForbiddenTransitionThrowsAndLeavesRequestUnchanged(AbsenceStatus $from, AbsenceStatus $to): void
    {
        // Arrange
        $absence = $this->absenceWithStatus($from);
        $updatedAt = $absence->getUpdatedAt();

        // Act
        try {
            $this->transition->apply($absence, $to);
            self::fail('An InvalidStatusTransitionException was expected.');
        } catch (InvalidStatusTransitionException) {
        }

        // Assert
        self::assertSame($from, $absence->getStatus());
        self::assertSame($updatedAt, $absence->getUpdatedAt());
    }

    private function absenceWithStatus(AbsenceStatus $status): Absence
    {
        $absence = new Absence();

        if (AbsenceStatus::Pending !== $status) {
            $absence->setStatus($status, new \DateTimeImmutable('2026-11-30 09:00:00'));
        }

        return $absence;
    }
}
