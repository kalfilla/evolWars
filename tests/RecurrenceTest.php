<?php

declare(strict_types=1);

use App\Domain\{Dates, Recurrence};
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
