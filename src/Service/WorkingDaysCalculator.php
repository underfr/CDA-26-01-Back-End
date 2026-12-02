<?php

namespace App\Service;

/**
 * Counts the working days of an absence request (BR-16).
 *
 * Pure calculation, no database: Saturdays and Sundays are excluded,
 * public holidays are counted as working days (AS-01).
 */
class WorkingDaysCalculator
{
    /**
     * Number of working days between two dates, both included.
     * The time of day is ignored: an absence is made of whole days (BR-18).
     *
     * @throws \InvalidArgumentException when the end date is before the start date (BR-12)
     */
    public function countBetween(\DateTimeImmutable $start, \DateTimeImmutable $end): int
    {
        $start = $start->setTime(0, 0);
        $end = $end->setTime(0, 0);

        if ($end < $start) {
            throw new \InvalidArgumentException('The end date cannot be before the start date.');
        }

        $workingDays = 0;
        $period = new \DatePeriod($start, new \DateInterval('P1D'), $end, \DatePeriod::INCLUDE_END_DATE);

        foreach ($period as $day) {
            if ($day->format('N') < 6) { // ISO-8601: 6 = Saturday, 7 = Sunday
                ++$workingDays;
            }
        }

        return $workingDays;
    }
}
