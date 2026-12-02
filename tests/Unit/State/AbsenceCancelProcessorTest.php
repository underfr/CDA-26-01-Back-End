<?php

namespace App\Tests\Unit\State;

use ApiPlatform\Metadata\Post;
use App\Entity\Absence;
use App\Enum\AbsenceStatus;
use App\Exception\InvalidStatusTransitionException;
use App\Service\AbsenceStatusTransition;
use App\State\AbsenceCancelProcessor;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

/**
 * Unit tests for the processor behind POST /api/absences/{id}/cancel (API-7).
 *
 * Test plan references: UT-CA-01 and UT-CA-02 (docs/test-plan.md).
 * Who may cancel is the voter's job (UT-VO-08 to UT-VO-11), so it is not tested here.
 */
final class AbsenceCancelProcessorTest extends TestCase
{
    #[TestDox('UT-CA-01 Cancelling a pending request sets it to CANCELLED and saves it')]
    public function testCancelPendingRequest(): void
    {
        // Arrange
        $now = new \DateTimeImmutable('2026-12-02 10:00:00');
        $absence = new Absence();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $processor = new AbsenceCancelProcessor(new AbsenceStatusTransition(new MockClock($now)), $entityManager);

        // Act
        $result = $processor->process($absence, new Post());

        // Assert
        self::assertSame($absence, $result);
        self::assertSame(AbsenceStatus::Cancelled, $absence->getStatus());
        self::assertEquals($now, $absence->getUpdatedAt());
    }

    #[TestDox('UT-CA-02 Cancelling a rejected request throws and saves nothing')]
    public function testCancelRejectedRequestThrows(): void
    {
        // Arrange
        $absence = (new Absence())->setStatus(AbsenceStatus::Rejected, new \DateTimeImmutable('2026-12-01'));
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $processor = new AbsenceCancelProcessor(new AbsenceStatusTransition(new MockClock()), $entityManager);

        // Assert
        $this->expectException(InvalidStatusTransitionException::class);

        // Act
        $processor->process($absence, new Post());
    }
}
