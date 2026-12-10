<?php

namespace App\Feature\Events\Application;

use App\Core\Api\Input;
use App\Core\DateTime\Dates;
use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/** Validates event recurrence input and computes its next scheduled occurrences. */
final class Recurrence
{
    /** La primera instancia es la fecha indicada; la regla determina las siguientes. */
    public function dates(DateTimeImmutable $start, array $rule): array
    {
        Input::only($rule, ['frequency', 'weekdays', 'monthDays', 'monthPosition', 'count', 'until', 'timeZone', 'interval']);
        $frequency = Input::choice($rule['frequency'] ?? null, 'frequency', ['weekly', 'biweekly', 'monthly', 'yearly']);
        if (isset($rule['count']) === isset($rule['until'])) {
            throw new BadRequestHttpException('Specify exactly one end date or occurrence count.');
        }
        $count = isset($rule['count']) ? Input::number($rule['count'], 'count', 260, 1) : 260;
        $until = isset($rule['until']) ? Dates::parse($rule['until']) : null;

        if (isset($rule['timeZone'])) {
            $zone = Input::choice($rule['timeZone'], 'timeZone', DateTimeZone::listIdentifiers());
            $local = $start->setTimezone(new DateTimeZone($zone));
            if ($local->getOffset() !== $start->getOffset()) {
                throw new BadRequestHttpException('The startsAt offset does not match timeZone.');
            }
            $start = $local;
        }
        $limit = $start->modify('+5 years');
        if ($until !== null && ($until < $start || $until > $limit)) {
            throw new BadRequestHttpException('The end must fall between the start and the following five years.');
        }
        $days = $rule['weekdays'] ?? [];
        if (!is_array($days) || !array_is_list($days)) {
            throw new BadRequestHttpException('weekdays must be a list of ISO weekdays (Monday = 1).');
        }
        foreach ($days as $day) {
            Input::number($day, 'weekdays', 7, 1);
        }
        if (!$days && $frequency !== 'monthly') {
            $days = [(int) $start->format('N')];
        }

        $monthDays = $rule['monthDays'] ?? [];
        if (!is_array($monthDays) || !array_is_list($monthDays)) {
            throw new BadRequestHttpException('monthDays must be a list of days in the month.');
        }
        foreach ($monthDays as $day) {
            Input::number($day, 'monthDays', 31, 1);
        }
        $monthPosition = isset($rule['monthPosition']) ? Input::number($rule['monthPosition'], 'monthPosition', 5, -1) : null;
        if ($monthPosition === 0) {
            throw new BadRequestHttpException('monthPosition must be between 1 and 5, or -1 for the last occurrence.');
        }
        $weekdayPattern = $monthPosition !== null || !empty($rule['weekdays']);
        $interval = Input::number($rule['interval'] ?? 1, 'interval', 52, 1);
        $weekStart = $start->modify('monday this week')->setTime(0, 0);
        $dates = [$start];
        for ($offset = 1; count($dates) < $count || $until !== null; ++$offset) {
            // Derivar del inicio evita que un salto de hora en marzo desplace las siguientes instancias.
            $next = $start->modify("+$offset days");
            if ($next > ($until ?? $limit)) {
                break;
            }
            $week = intdiv((int) $weekStart->diff($next->setTime(0, 0))->days, 7);
            $months = ((int) $next->format('Y') - (int) $start->format('Y')) * 12
                + (int) $next->format('n') - (int) $start->format('n');
            $years = (int) $next->format('Y') - (int) $start->format('Y');
            $dayMatches = $days ? in_array((int) $next->format('N'), $days, true) : $next->format('N') === $start->format('N');
            $position = intdiv((int) $next->format('j') - 1, 7) + 1;
            $positionMatches = $monthPosition === -1
                ? (int) $next->format('j') + 7 > (int) $next->format('t')
                : $position === ($monthPosition ?? (intdiv((int) $start->format('j') - 1, 7) + 1));
            $matches = match ($frequency) {
                'monthly' => $months % $interval === 0 && ($weekdayPattern
                    ? $dayMatches && $positionMatches
                    : ($monthDays ? in_array((int) $next->format('j'), $monthDays, true) : $next->format('j') === $start->format('j'))),
                'yearly' => $years % $interval === 0 && ($weekdayPattern
                    ? (int) $next->format('n') === (int) $start->format('n') && $dayMatches && $positionMatches
                    : $next->format('n-j') === $start->format('n-j')),
                'biweekly' => $week % (2 * $interval) === 0 && in_array((int) $next->format('N'), $days, true),
                'weekly' => $week % $interval === 0 && in_array((int) $next->format('N'), $days, true),
            };
            if ($frequency === 'monthly' && $monthPosition === null && !$monthDays && $days) {
                // Misma posición semanal dentro del mes, aplicada a los días elegidos.
                $matches = $matches && intdiv((int) $next->format('j') - 1, 7) === intdiv((int) $start->format('j') - 1, 7);
            }
            if ($matches) {
                $dates[] = $next;
                if (count($dates) > 260) {
                    throw new BadRequestHttpException('The series exceeds the 260 occurrence limit.');
                }
            }
        }
        if ($until === null && count($dates) !== $count) {
            throw new BadRequestHttpException('The requested occurrences exceed the five-year limit.');
        }

        return $dates;
    }
}
