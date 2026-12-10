<?php

declare(strict_types=1);

use App\Core\DateTime\Dates;
use App\Feature\Events\Application\Recurrence;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class RecurrenceTest extends TestCase
{
    public function testBiweeklyUsesIsoWeeksAndInclusiveEndDate(): void
    {
        $series = (new Recurrence())->dates(Dates::parse('2026-12-07T21:30:00+01:00'), [
            'frequency' => 'biweekly', 'weekdays' => [1, 3], 'until' => '2026-12-21T20:30:00Z',
        ]);

        self::assertSame(['2026-12-07', '2026-12-09', '2026-12-21'], $this->days($series));
    }

    public function testMonthlyDoesNotMoveTheThirtyFirstIntoTheFollowingMonth(): void
    {
        $series = (new Recurrence())->dates(Dates::parse('2027-01-31T21:30:00Z'), [
            'frequency' => 'monthly', 'count' => 3,
        ]);

        self::assertSame(['2027-01-31', '2027-03-31', '2027-05-31'], $this->days($series));
    }

    public function testMonthlyWeekdayMatchesItsPositionInTheMonth(): void
    {
        $series = (new Recurrence())->dates(Dates::parse('2027-01-11T21:30:00Z'), [
            'frequency' => 'monthly', 'weekdays' => [1], 'count' => 3,
        ]);

        self::assertSame(['2027-01-11', '2027-02-08', '2027-03-08'], $this->days($series));
    }

    public function testMonthlyCanSelectSpecificDaysOfEachMonth(): void
    {
        $series = (new Recurrence())->dates(Dates::parse('2027-01-05T21:30:00Z'), [
            'frequency' => 'monthly', 'monthDays' => [5, 20], 'count' => 5,
        ]);

        self::assertSame(['2027-01-05', '2027-01-20', '2027-02-05', '2027-02-20', '2027-03-05'], $this->days($series));
    }

    public function testMonthlyCanSelectTheSecondWeekday(): void
    {
        $series = (new Recurrence())->dates(Dates::parse('2027-01-11T21:30:00Z'), [
            'frequency' => 'monthly', 'weekdays' => [1], 'monthPosition' => 2, 'count' => 3,
        ]);

        self::assertSame(['2027-01-11', '2027-02-08', '2027-03-08'], $this->days($series));
    }

    public function testYearlyRepeatsOnTheSameMonthAndDay(): void
    {
        $series = (new Recurrence())->dates(Dates::parse('2027-12-09T15:00:00Z'), [
            'frequency' => 'yearly', 'count' => 3,
        ]);

        self::assertSame(['2027-12-09', '2028-12-09', '2029-12-09'], $this->days($series));
    }

    public function testInvalidCalendarDateIsRejectedInsteadOfNormalized(): void
    {
        $this->expectException(BadRequestHttpException::class);
        Dates::parse('2026-02-31T21:30:00+01:00');
    }

    private function days(array $series): array
    {
        return array_map(static fn (DateTimeImmutable $day) => $day->format('Y-m-d'), $series);
    }
}
