<?php

namespace App\Tests\Unit\State;

use ApiPlatform\Metadata\Post;
use App\Entity\Absence;
use App\Entity\AbsenceType;
use App\Entity\LeaveBalance;
use App\Enum\AbsenceStatus;
use App\Exception\InvalidStatusTransitionException;
use App\Repository\LeaveBalanceRepository;
use App\Service\AbsenceStatusTransition;
use App\Service\LeaveBalanceService;
use App\State\AbsenceCancelProcessor;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

/**
 * Unit tests for the processor behind POST /api/absences/{id}/cancel (API-7).
 *
 * Test plan references: UT-CA-01 to UT-CA-03 (docs/test-plan.md).
 * Who may cancel is the voter's job (UT-VO-08 to UT-VO-11), so it is not tested here.
 * LeaveBalanceService is final, so the real one is used, with a stub of its repository.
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
        $processor = new AbsenceCancelProcessor(new AbsenceStatusTransition(new MockClock($now)), $entityManager, $this->leaveBalanceService());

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
        $processor = new AbsenceCancelProcessor(new AbsenceStatusTransition(new MockClock()), $entityManager, $this->leaveBalanceService());

        // Assert
        $this->expectException(InvalidStatusTransitionException::class);

        // Act
        $processor->process($absence, new Post());
    }

    #[TestDox('UT-CA-03 Cancelling an approved request gives its days back to the balance')]
    public function testCancelApprovedRequestCreditsBalance(): void
    {
        // Arrange: 5 approved days of paid leave, already deducted from the balance
        $absence = (new Absence())
            ->setAbsenceType((new AbsenceType())->setCode('PAID_LEAVE')->setLabel('Congés payés')->setDeductsFromBalance(true))
            ->setStartDate(new \DateTimeImmutable('2026-12-07'))
            ->setDaysCount(5)
            ->setStatus(AbsenceStatus::Approved, new \DateTimeImmutable('2026-12-01'));
        $balance = (new LeaveBalance())->setYear(2026)->setAcquired(25)->setTaken(5);
        $processor = new AbsenceCancelProcessor(
            new AbsenceStatusTransition(new MockClock()),
            self::createStub(EntityManagerInterface::class),
            $this->leaveBalanceService($balance),
        );

        // Act
        $processor->process($absence, new Post());

        // Assert
        self::assertSame(AbsenceStatus::Cancelled, $absence->getStatus());
        self::assertSame(0, $balance->getTaken());
    }

    /**
     * The real balance service, whose repository returns the given balance (or null when there is none).
     */
    private function leaveBalanceService(?LeaveBalance $balance = null): LeaveBalanceService
    {
        $repository = self::createStub(LeaveBalanceRepository::class);
        $repository->method('findOneBy')->willReturn($balance);

        return new LeaveBalanceService($repository);
    }
}