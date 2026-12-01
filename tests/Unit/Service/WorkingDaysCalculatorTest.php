<?php

namespace App\Tests\Unit\Service;

use App\Service\WorkingDaysCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for WorkingDaysCalculator (test plan references: UT-WD-xx).
 */
final class WorkingDaysCalculatorTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function periodProvider(): iterable
    {
        yield 'UT-WD-01 A full week counts 5 days' => ['2026-12-07', '2026-12-11', 5];
        yield 'UT-WD-02 A single weekday counts 1 day' => ['2026-12-07', '2026-12-07', 1];
        yield 'UT-WD-03 A weekend only counts 0 days' => ['2026-12-12', '2026-12-13', 0];
        yield 'UT-WD-04 A period spanning a weekend skips it' => ['2026-12-11', '2026-12-14', 2];
        yield 'UT-WD-05 Two weeks count 10 days' => ['2026-12-07', '2026-12-18', 10];
        yield 'UT-WD-07 A public holiday counts as a working day' => ['2026-12-30', '2027-01-01', 3];
    }

    #[DataProvider('periodProvider')]
    #[TestDox('$_dataName')]
    public function testCountsWorkingDaysBetweenTwoDates(string $start, string $end, int $expected): void
    {
        // Arrange
        $calculator = new WorkingDaysCalculator();

        // Act
        $workingDays = $calculator->countBetween(new \DateTimeImmutable($start), new \DateTimeImmutable($end));

        // Assert
        self::assertSame($expected, $workingDays);
    }

    #[TestDox('UT-WD-06 An end date before the start date is rejected')]
    public function testEndDateBeforeStartDateThrowsException(): void
    {
        // Arrange
        $calculator = new WorkingDaysCalculator();

        // Assert
        $this->expectException(\InvalidArgumentException::class);

        // Act
        $calculator->countBetween(new \DateTimeImmutable('2026-12-11'), new \DateTimeImmutable('2026-12-07'));
    }
}
