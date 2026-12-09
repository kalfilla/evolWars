<?php

namespace App\Domain;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class Recurrence
{
    /** La primera instancia es la fecha indicada; la regla determina las siguientes. */
    public function dates(DateTimeImmutable $start, array $rule): array
    {
        Input::only($rule, ['frequency', 'weekdays', 'count', 'until', 'timeZone', 'interval']);
        $frequency = Input::choice($rule['frequency'] ?? null, 'frequency', ['weekly', 'biweekly', 'monthly']);
        if (isset($rule['count']) === isset($rule['until'])) {
            throw new BadRequestHttpException('Indica exactamente una fecha de fin o un número de ocurrencias.');
        }
        $count = isset($rule['count']) ? Input::number($rule['count'], 'count', 260, 1) : 260;
        $until = isset($rule['until']) ? Dates::parse($rule['until']) : null;

        if (isset($rule['timeZone'])) {
            $zone = Input::choice($rule['timeZone'], 'timeZone', DateTimeZone::listIdentifiers());
            $local = $start->setTimezone(new DateTimeZone($zone));
            if ($local->getOffset() !== $start->getOffset()) {
                throw new BadRequestHttpException('El desplazamiento de startsAt no coincide con timeZone.');
            }
            $start = $local;
        }
        $limit = $start->modify('+5 years');
        if ($until !== null && ($until < $start || $until > $limit)) {
            throw new BadRequestHttpException('El fin debe estar entre el comienzo y los cinco años siguientes.');
        }
        $days = $rule['weekdays'] ?? [];
        if (!is_array($days) || !array_is_list($days)) {
            throw new BadRequestHttpException('weekdays debe ser una lista de días ISO (lunes = 1).');
        }
        foreach ($days as $day) {
            Input::number($day, 'weekdays', 7, 1);
        }
        if (!$days && $frequency !== 'monthly') {
            $days = [(int) $start->format('N')];
        }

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
            $matches = match ($frequency) {
                'monthly' => $months % $interval === 0 && ($days ? in_array((int) $next->format('N'), $days, true) : $next->format('j') === $start->format('j')),
                'biweekly' => $week % (2 * $interval) === 0 && in_array((int) $next->format('N'), $days, true),
                'weekly' => $week % $interval === 0 && in_array((int) $next->format('N'), $days, true),
            };
            if ($frequency === 'monthly' && $days) {
                // Misma posición semanal dentro del mes, aplicada a los días elegidos.
                $matches = $matches && intdiv((int) $next->format('j') - 1, 7) === intdiv((int) $start->format('j') - 1, 7);
            }
            if ($matches) {
                $dates[] = $next;
                if (count($dates) > 260) {
                    throw new BadRequestHttpException('La serie supera las 260 ocurrencias.');
                }
            }
        }
        if ($until === null && count($dates) !== $count) {
            throw new BadRequestHttpException('Las ocurrencias solicitadas superan el límite de cinco años.');
        }

        return $dates;
    }
}
