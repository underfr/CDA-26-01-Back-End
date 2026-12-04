<?php

namespace App\Tests\Unit\Service;

use App\Entity\Absence;
use App\Entity\Decision;
use App\Entity\User;
use App\Enum\AbsenceStatus;
use App\Enum\DecisionOutcome;
use App\Exception\AbsenceAlreadyProcessedException;
use App\Exception\BusinessRuleException;
use App\Service\AbsenceStatusTransition;
use App\Service\DecisionService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use App\Entity\AbsenceType;
use App\Entity\LeaveBalance;
use App\Repository\LeaveBalanceRepository;
use App\Service\LeaveBalanceService;

/**
 * Unit tests for DecisionService (test plan references: UT-DE-xx).
 * M1 decides on request A1 of E1, which is PENDING: 5 days of paid leave from 07/12/2026.
 * E1 has 25 days of paid leave, none taken. LeaveBalanceService is final, so the real one
 * is used, with a stub of its repository.
 */
final class DecisionServiceTest extends TestCase
{
    private MockClock $clock;
    private User $manager;
    private Absence $absence;
    private LeaveBalance $balance;

    protected function setUp(): void
    {
        $this->clock = new MockClock('2026-12-01 10:00:00', 'Europe/Paris');
        $this->manager = (new User())->setEmail('m1@example.com');
        $this->absence = (new Absence())
            ->setEmployee((new User())->setEmail('e1@example.com')->setManager($this->manager))
            ->setAbsenceType((new AbsenceType())->setCode('PAID_LEAVE')->setLabel('Congés payés')->setDeductsFromBalance(true))
            ->setStartDate(new \DateTimeImmutable('2026-12-07'))
            ->setDaysCount(5);
        $this->balance = (new LeaveBalance())->setYear(2026)->setAcquired(25)->setTaken(0);
    }
    #[TestDox('UT-DE-01 Approving creates the decision and approves the request')]
    public function testApproveCreatesDecisionAndApprovesRequest(): void
    {
        // Arrange
        $entityManager = $this->createMock(EntityManagerInterface::class);

        // Assert (persist is checked when it is called)
        $entityManager->expects(self::once())->method('persist')->with(self::isInstanceOf(Decision::class));

        // Act
        $decision = $this->service($entityManager)->decide($this->absence, $this->manager, DecisionOutcome::Approved);

        // Assert
        self::assertSame($this->manager, $decision->getDecidedBy());
        self::assertSame(DecisionOutcome::Approved, $decision->getOutcome());
        self::assertEquals($this->clock->now(), $decision->getDecidedAt());
        self::assertSame(AbsenceStatus::Approved, $this->absence->getStatus());
        self::assertSame([$decision], $this->absence->getDecisions()->toArray());
        self::assertSame(5, $this->balance->getTaken()); // BR-83
    }

    #[TestDox('UT-DE-02 Rejecting with a comment creates the decision and rejects the request')]
    public function testRejectWithCommentRejectsRequest(): void
    {
        // Act
        $decision = $this->service()->decide($this->absence, $this->manager, DecisionOutcome::Rejected, 'Période chargée');

        // Assert
        self::assertSame('Période chargée', $decision->getComment());
        self::assertSame(AbsenceStatus::Rejected, $this->absence->getStatus());
    }

    /**
     * @return iterable<string, array{?string}>
     */
    public static function missingCommentProvider(): iterable
    {
        yield 'UT-DE-03 Rejecting without a comment is refused' => [null];
        yield 'UT-DE-04 Rejecting with a whitespace-only comment is refused' => ['   '];
    }

    #[DataProvider('missingCommentProvider')]
    #[TestDox('$_dataName')]
    public function testRejectWithoutCommentIsRefused(?string $comment): void
    {
        $this->assertRefused(BusinessRuleException::class, DecisionOutcome::Rejected, $comment);
        self::assertSame(AbsenceStatus::Pending, $this->absence->getStatus());
    }

    #[TestDox('UT-DE-05 Approving without a comment is accepted')]
    public function testApproveWithoutCommentIsAccepted(): void
    {
        // Act
        $decision = $this->service()->decide($this->absence, $this->manager, DecisionOutcome::Approved, null);

        // Assert
        self::assertNull($decision->getComment());
        self::assertSame(AbsenceStatus::Approved, $this->absence->getStatus());
    }

    /**
     * @return iterable<string, array{AbsenceStatus}>
     */
    public static function processedRequestProvider(): iterable
    {
        yield 'UT-DE-06 A decision on an approved request is refused' => [AbsenceStatus::Approved];
        yield 'UT-DE-07 A decision on a cancelled request is refused' => [AbsenceStatus::Cancelled];
    }

    #[TestDox('UT-DE-08 Approving with too few days left is refused and the request stays PENDING')]
    public function testApproveWithInsufficientBalanceIsRefused(): void
    {
        // Arrange: 2 days left for 5 requested
        $this->balance->setTaken(23);

        // Act + Assert
        $this->assertRefused(BusinessRuleException::class, DecisionOutcome::Approved);
        self::assertSame(AbsenceStatus::Pending, $this->absence->getStatus());
        self::assertSame(23, $this->balance->getTaken());
    }

    #[DataProvider('processedRequestProvider')]
    #[TestDox('$_dataName')]
    public function testDecisionOnProcessedRequestIsRefused(AbsenceStatus $status): void
    {
        // Arrange
        $this->absence->setStatus($status, new \DateTimeImmutable('2026-11-30'));

        // Act + Assert
        $this->assertRefused(AbsenceAlreadyProcessedException::class, DecisionOutcome::Approved);
        self::assertSame($status, $this->absence->getStatus());
    }

    private function service(?EntityManagerInterface $entityManager = null): DecisionService
    {
        return new DecisionService(
            new AbsenceStatusTransition($this->clock),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $this->clock,
            new LeaveBalanceService($this->balanceRepository()),
        );
    }

    /**
     * Always returns the balance of E1, whatever the criteria.
     */
    private function balanceRepository(): LeaveBalanceRepository
    {
        $repository = self::createStub(LeaveBalanceRepository::class);
        $repository->method('findOneBy')->willReturn($this->balance);

        return $repository;
    }

    /**
     * The service must throw the given exception, save nothing and add nothing to the history.
     *
     * @param class-string<\Throwable> $exception
     */
    private function assertRefused(string $exception, DecisionOutcome $outcome, ?string $comment = null): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');

        try {
            $this->service($entityManager)->decide($this->absence, $this->manager, $outcome, $comment);
            self::fail($exception . ' was expected.');
        } catch (BusinessRuleException $e) {
            self::assertInstanceOf($exception, $e);
        }

        self::assertCount(0, $this->absence->getDecisions());
    }
}
