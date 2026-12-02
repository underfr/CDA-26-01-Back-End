<?php

namespace App\Tests\Unit\Service;

use App\Entity\Absence;
use App\Entity\AbsenceType;
use App\Entity\User;
use App\Enum\AbsenceStatus;
use App\Exception\BusinessRuleException;
use App\Repository\AbsenceRepository;
use App\Service\AbsenceRequestService;
use App\Service\WorkingDaysCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

/**
 * Unit tests for AbsenceRequestService (test plan references: UT-AR-xx).
 * Today is Tuesday 01/12/2026 in Paris.
 */
final class AbsenceRequestServiceTest extends TestCase
{
    private User $employee;

    protected function setUp(): void
    {
        $this->employee = (new User())->setEmail('e1@example.com');
    }

    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function acceptedRequestProvider(): iterable
    {
        yield 'UT-AR-01 A valid request is created PENDING for the employee' => ['2026-12-07', '2026-12-11', 5];
        yield 'UT-AR-03 A one-day request (start = end) is accepted' => ['2026-12-07', '2026-12-07', 1];
        yield 'UT-AR-05 A request starting today is accepted' => ['2026-12-01', '2026-12-01', 1];
        yield 'UT-AR-14 A very long request is accepted (no maximum length)' => ['2026-12-07', '2027-03-26', 80];
    }

    #[DataProvider('acceptedRequestProvider')]
    #[TestDox('$_dataName')]
    public function testValidRequestIsCompleted(string $start, string $end, int $expectedDays): void
    {
        // Arrange
        $absence = $this->request($start, $end);

        // Act
        $this->service()->submit($absence, $this->employee);

        // Assert
        self::assertSame($this->employee, $absence->getEmployee());
        self::assertSame(AbsenceStatus::Pending, $absence->getStatus());
        self::assertSame($expectedDays, $absence->getDaysCount());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function rejectedPeriodProvider(): iterable
    {
        yield 'UT-AR-02 An end date before the start date is rejected' => ['2026-12-11', '2026-12-07'];
        yield 'UT-AR-04 A start date in the past is rejected' => ['2026-11-30', '2026-12-02'];
        yield 'UT-AR-09 A weekend-only request is rejected' => ['2026-12-12', '2026-12-13'];
    }

    #[DataProvider('rejectedPeriodProvider')]
    #[TestDox('$_dataName')]
    public function testInvalidPeriodIsRejected(string $start, string $end): void
    {
        $this->assertRejected($this->service(), $this->request($start, $end));
    }

    #[TestDox('UT-AR-06 An inactive absence type is rejected')]
    public function testInactiveAbsenceTypeIsRejected(): void
    {
        $this->assertRejected($this->service(), $this->request('2026-12-07', '2026-12-11', typeIsActive: false));
    }

    #[TestDox('UT-AR-07 A request overlapping another one is rejected')]
    public function testOverlappingRequestIsRejected(): void
    {
        // Arrange
        $repository = $this->createStub(AbsenceRepository::class);
        $repository->method('findOverlapping')->willReturn([new Absence()]);

        // Act + Assert
        $this->assertRejected($this->service($repository), $this->request('2026-12-07', '2026-12-11'));
    }

    #[TestDox('UT-AR-08 The overlap check only looks at PENDING and APPROVED requests of the employee')]
    public function testOverlapCheckUsesPendingAndApprovedStatuses(): void
    {
        // Arrange
        $absence = $this->request('2026-12-07', '2026-12-11');
        $repository = $this->createMock(AbsenceRepository::class);

        // Assert
        $repository->expects(self::once())
            ->method('findOverlapping')
            ->with($this->employee, $absence->getStartDate(), $absence->getEndDate(), [AbsenceStatus::Pending, AbsenceStatus::Approved])
            ->willReturn([]);

        // Act
        $this->service($repository)->submit($absence, $this->employee);
    }

    #[TestDox('UT-AR-10 A days count sent by the client is replaced by the computed one')]
    public function testClientDaysCountIsIgnored(): void
    {
        // Arrange
        $absence = $this->request('2026-12-07', '2026-12-11')->setDaysCount(99);

        // Act
        $this->service()->submit($absence, $this->employee);

        // Assert
        self::assertSame(5, $absence->getDaysCount());
        self::assertSame(AbsenceStatus::Pending, $absence->getStatus());
    }

    #[TestDox('UT-AR-13 "Today" is evaluated in Paris time')]
    public function testTodayIsEvaluatedInParisTime(): void
    {
        // Arrange: 01/12 23:30 UTC is already 02/12 00:30 in Paris
        $clock = new MockClock('2026-12-01 23:30:00', 'UTC');

        // Act + Assert
        $this->assertRejected($this->service(clock: $clock), $this->request('2026-12-01', '2026-12-01'));
    }

    private function service(?AbsenceRepository $repository = null, ?MockClock $clock = null): AbsenceRequestService
    {
        return new AbsenceRequestService(
            $repository ?? $this->createStub(AbsenceRepository::class),
            new WorkingDaysCalculator(),
            $clock ?? new MockClock('2026-12-01 10:00:00', 'Europe/Paris'),
        );
    }

    private function request(string $start, string $end, bool $typeIsActive = true): Absence
    {
        $type = (new AbsenceType())->setCode('PAID_LEAVE')->setLabel('Congés payés')->setIsActive($typeIsActive);

        return (new Absence())
            ->setAbsenceType($type)
            ->setStartDate(new \DateTimeImmutable($start))
            ->setEndDate(new \DateTimeImmutable($end));
    }

    /**
     * The service must throw and leave the request untouched (no author, no days count).
     */
    private function assertRejected(AbsenceRequestService $service, Absence $absence): void
    {
        try {
            $service->submit($absence, $this->employee);
            self::fail('A BusinessRuleException was expected.');
        } catch (BusinessRuleException) {
        }

        self::assertNull($absence->getEmployee());
        self::assertNull($absence->getDaysCount());
    }
}
