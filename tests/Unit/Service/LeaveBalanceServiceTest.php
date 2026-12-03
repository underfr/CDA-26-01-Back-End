<?php

namespace App\Tests\Unit\Service;

use App\Entity\Absence;
use App\Entity\AbsenceType;
use App\Entity\LeaveBalance;
use App\Entity\User;
use App\Exception\BusinessRuleException;
use App\Repository\LeaveBalanceRepository;
use App\Service\LeaveBalanceService;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for LeaveBalanceService (API-9 / TEST-5).
 *
 * Test plan references: UT-LB-01 to UT-LB-08 (docs/test-plan.md).
 * The repository is replaced by a test double, so no database is needed.
 * Unless stated otherwise, E1 asks for 5 days of paid leave from 07/12/2026.
 */
final class LeaveBalanceServiceTest extends TestCase
{
    #[TestDox('UT-LB-01 Enough days remain: the request is accepted')]
    public function testDeductWithEnoughDaysIsAccepted(): void
    {
        // Arrange
        $balance = $this->balance(acquired: 10, taken: 0);

        // Act
        $this->service($balance)->deduct($this->absence());

        // Assert
        self::assertSame(5, $balance->getTaken());
    }

    #[TestDox('UT-LB-02 Exactly enough days remain: the request is accepted and nothing is left')]
    public function testDeductWithExactlyEnoughDaysIsAccepted(): void
    {
        // Arrange
        $balance = $this->balance(acquired: 5, taken: 0);

        // Act
        $this->service($balance)->deduct($this->absence());

        // Assert
        self::assertSame(0, $balance->getRemaining());
    }

    #[TestDox('UT-LB-03 Too few days remain: the request is refused and the balance is unchanged')]
    public function testDeductWithTooFewDaysIsRefused(): void
    {
        // Arrange
        $balance = $this->balance(acquired: 25, taken: 23);

        // Act
        try {
            $this->service($balance)->deduct($this->absence());
            self::fail('A BusinessRuleException was expected.');
        } catch (BusinessRuleException) {
        }

        // Assert
        self::assertSame(23, $balance->getTaken());
    }

    #[TestDox('UT-LB-04 A type that is not deducted is not checked')]
    public function testTypeNotDeductedIsNotChecked(): void
    {
        // Arrange
        $repository = $this->createMock(LeaveBalanceRepository::class);
        $service = new LeaveBalanceService($repository);

        // Assert (no balance is even looked for)
        $repository->expects(self::never())->method('findOneBy');

        // Act
        $service->deduct($this->absence(deducted: false));
    }

    #[TestDox('UT-LB-05 Approving adds the days to the days taken')]
    public function testDeductAddsDaysToDaysTaken(): void
    {
        // Arrange
        $balance = $this->balance(acquired: 25, taken: 3);

        // Act
        $this->service($balance)->deduct($this->absence());

        // Assert
        self::assertSame(8, $balance->getTaken());
    }

    #[TestDox('UT-LB-06 Cancelling an approved request gives its days back')]
    public function testCreditGivesDaysBack(): void
    {
        // Arrange
        $balance = $this->balance(acquired: 25, taken: 8);

        // Act
        $this->service($balance)->credit($this->absence());

        // Assert
        self::assertSame(3, $balance->getTaken());
    }

    #[TestDox('UT-LB-07 A request over two years counts on the year of its start date')]
    public function testRequestOverTwoYearsUsesStartYear(): void
    {
        // Arrange
        $repository = $this->createMock(LeaveBalanceRepository::class);
        $service = new LeaveBalanceService($repository);

        // Assert (the balance looked for is the 2026 one)
        $repository->expects(self::once())
            ->method('findOneBy')
            ->with(self::callback(static fn (array $criteria): bool => 2026 === $criteria['year']))
            ->willReturn($this->balance(acquired: 25, taken: 0));

        // Act
        $service->deduct($this->absence(startDate: '2026-12-30', days: 2));
    }

    #[TestDox('UT-LB-08 No balance for the year: the request is refused')]
    public function testMissingBalanceIsRefused(): void
    {
        // Assert
        $this->expectException(BusinessRuleException::class);

        // Act
        $this->service(null)->deduct($this->absence());
    }

    /**
     * A service whose repository returns the given balance (or null when there is none).
     */
    private function service(?LeaveBalance $balance): LeaveBalanceService
    {
        $repository = self::createStub(LeaveBalanceRepository::class);
        $repository->method('findOneBy')->willReturn($balance);

        return new LeaveBalanceService($repository);
    }

    private function balance(int $acquired, int $taken): LeaveBalance
    {
        return (new LeaveBalance())->setYear(2026)->setAcquired($acquired)->setTaken($taken);
    }

    private function absence(bool $deducted = true, string $startDate = '2026-12-07', int $days = 5): Absence
    {
        $type = (new AbsenceType())->setCode('PAID_LEAVE')->setLabel('Congés payés')->setDeductsFromBalance($deducted);

        return (new Absence())
            ->setEmployee((new User())->setEmail('e1@example.com'))
            ->setAbsenceType($type)
            ->setStartDate(new \DateTimeImmutable($startDate))
            ->setDaysCount($days);
    }
}