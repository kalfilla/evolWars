<?php

namespace App\Feature\Calendar\Application;

use App\Core\Api\Representation;
use App\Core\DateTime\Dates;
use App\Core\Security\Visibility;
use App\Feature\Events\Entity\Attendance;
use App\Feature\Events\Entity\Event;
use App\Feature\Events\Application\Recurrence;
use App\Feature\Users\Entity\User;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/** Expands recurring event series into stable virtual occurrences for a requested range. */
final class OpenSeries
{
    public function __construct(private EntityManagerInterface $em, private Recurrence $recurrence) {}

    public function configure(Event $event, DateTimeImmutable $origin, array $rule): void
    {
        unset($rule['until'], $rule['count']);
        $this->recurrence->dates($origin, $rule + ['count' => 1]);
        $event->occurrenceAt = $event->startsAt;
        $event->repeatRule = $rule + [
            'origin' => Representation::date($event->startsAt),
            'ends' => Representation::date($event->endsAt),
            'offset' => $origin->format('P'),
            'published' => false,
        ];
    }

    /** Materializa ocurrencias solo al consultar un intervalo, con identificadores estables. */
    public function expand(User $viewer, array $params): void
    {
        $now = Dates::now();
        $end = isset($params['end']) ? Dates::utc(Dates::parse($params['end'])) : null;
        $start = isset($params['start']) ? Dates::utc(Dates::parse($params['start'])) : ($end ?? $now)->modify('-6 months');
        $end ??= $start->modify('+1 year');
        if ($end > $start->modify('+5 years')) {
            throw new \Symfony\Component\HttpKernel\Exception\BadRequestHttpException('Query a range of no more than five years.');
        }
        if ($end <= $start) {
            return;
        }

        $query = $this->em->getRepository(Event::class)->createQueryBuilder('r')->where('r.repeatRule IS NOT NULL');
        Visibility::apply($query, $viewer, 'events');
        foreach ($query->getQuery()->getResult() as $anchor) {
            $this->em->wrapInTransaction(function () use ($anchor, $start, $end): void {
                $this->em->refresh($anchor, LockMode::PESSIMISTIC_WRITE);
                $rule = $anchor->repeatRule;
                $origin = Dates::parse($rule['origin'])->setTimezone(new DateTimeZone($rule['timeZone'] ?? $rule['offset']));
                $duration = Dates::parse($rule['origin'])->diff(Dates::parse($rule['ends']));
                $windowStart = $start->sub($duration);
                $rows = $this->em->getConnection()->fetchFirstColumn(
                    'SELECT occurrence_at FROM ew_event_events WHERE series = ? AND occurrence_at >= ? AND occurrence_at <= ?',
                    [$anchor->series, $windowStart->format('Y-m-d H:i:s.u'), $end->format('Y-m-d H:i:s.u')],
                );
                $existing = array_fill_keys(array_map(static fn ($date) => (new DateTimeImmutable($date))->format('U.u'), $rows), true);
                if (isset($rule['lineup'])) {
                    $users = $this->em->getRepository(User::class)->findBy(['id' => $rule['lineup'], 'active' => true]);
                }
                foreach ($this->dates($origin, $windowStart, $end, $rule) as $date) {
                    if (isset($existing[$date->format('U.u')])) {
                        continue;
                    }
                    $event = clone $anchor;
                    $event->id = null;
                    $event->repeatRule = null;
                    $event->occurrenceAt = $event->startsAt = Dates::utc($date);
                    $event->endsAt = $event->startsAt->add($duration);
                    $event->status = $rule['published'] ? 'published' : 'draft';
                    $event->roundsWon = $event->roundsLost = $event->roundHalves = null;
                    $event->resultFields = [];
                    $event->revision = 1;
                    $event->updatedAt = Dates::now();
                    $this->em->persist($event);
                    foreach ($users ?? [] as $user) {
                        $attendance = new Attendance();
                        $attendance->event = $event;
                        $attendance->user = $user;
                        $attendance->selected = true;
                        $attendance->updatedAt = $event->updatedAt;
                        $this->em->persist($attendance);
                    }
                }
            });
        }
    }

    /** @return iterable<DateTimeImmutable> */
    private function dates(DateTimeImmutable $origin, DateTimeImmutable $from, DateTimeImmutable $to, array $rule): iterable
    {
        $interval = $rule['interval'] ?? 1;
        $days = $rule['weekdays'] ?? [];
        $monthDays = $rule['monthDays'] ?? [];
        $monthPosition = $rule['monthPosition'] ?? null;
        $weekStart = $origin->modify('monday this week')->setTime(0, 0);
        $fromLocal = $from->setTimezone($origin->getTimezone())->setTime(0, 0);
        $offset = max(0, (int) $origin->setTime(0, 0)->diff($fromLocal)->format('%r%a') - 1);
        for (;; ++$offset) {
            $date = $origin->modify("+$offset days");
            if ($date >= $to) {
                return;
            }
            if ($date < $from) {
                continue;
            }

            $week = intdiv((int) $weekStart->diff($date->setTime(0, 0))->days, 7);
            $month = ((int) $date->format('Y') - (int) $origin->format('Y')) * 12
                + (int) $date->format('n') - (int) $origin->format('n');
            $years = (int) $date->format('Y') - (int) $origin->format('Y');
            $weekday = in_array((int) $date->format('N'), $days ?: [(int) $origin->format('N')], true);
            $position = intdiv((int) $date->format('j') - 1, 7) + 1;
            $positionMatches = $monthPosition === -1
                ? (int) $date->format('j') + 7 > (int) $date->format('t')
                : $position === ($monthPosition ?? (intdiv((int) $origin->format('j') - 1, 7) + 1));
            $matches = match ($rule['frequency']) {
                'weekly' => $week % $interval === 0 && $weekday,
                'biweekly' => $week % ($interval * 2) === 0 && $weekday,
                'monthly' => $month % $interval === 0 && ($monthPosition !== null || $days
                    ? $weekday && $positionMatches
                    : ($monthDays ? in_array((int) $date->format('j'), $monthDays, true) : $date->format('j') === $origin->format('j'))),
                'yearly' => $years % $interval === 0 && ($monthPosition !== null || $days
                    ? (int) $date->format('n') === (int) $origin->format('n') && $weekday && $positionMatches
                    : $date->format('n-j') === $origin->format('n-j')),
            };
            if ($offset === 0 || $matches) {
                yield $date;
            }
        }
    }
}
