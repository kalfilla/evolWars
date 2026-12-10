<?php

namespace App\Feature\Calendar\Application;

use App\Core\DateTime\Dates;
use App\Feature\Events\Entity\Event;

/** Builds calendar feeds and subscription links from visible events. */
final class Calendar
{
    public function __construct(private string $uidDomain) {}

    /** @param iterable<Event> $events */
    public function render(iterable $events): string
    {
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//evolWars//Calendario v3//ES', 'CALSCALE:GREGORIAN'];
        foreach ($events as $event) {
            array_push(
                $lines,
                'BEGIN:VEVENT',
                'UID:'.$event->id.'@'.$this->escape($this->uidDomain),
                'DTSTAMP:'.$this->stamp($event->updatedAt),
                'LAST-MODIFIED:'.$this->stamp($event->updatedAt),
                'SEQUENCE:'.$event->revision,
                'DTSTART:'.$this->stamp($event->startsAt),
                'DTEND:'.$this->stamp($event->endsAt),
                'SUMMARY:'.$this->escape($event->title),
                'DESCRIPTION:'.$this->escape($event->description),
                'LOCATION:'.$this->escape($event->server),
                'STATUS:'.match ($event->status) {
                    'cancelled' => 'CANCELLED', 'published' => 'CONFIRMED', default => 'TENTATIVE',
                },
                'END:VEVENT',
            );
        }
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map($this->fold(...), $lines))."\r\n";
    }

    private function stamp(\DateTimeImmutable $date): string
    {
        return Dates::utc($date)->format('Ymd\THis\Z');
    }

    private function escape(string $value): string
    {
        return str_replace(["\\", "\r\n", "\r", "\n", ';', ','], ["\\\\", '\n', '\n', '\n', '\;', '\,'], $value);
    }

    private function fold(string $line): string
    {
        $folded = '';
        while (strlen($line) > 75) {
            $part = mb_strcut($line, 0, 75, 'UTF-8');
            $folded .= $part."\r\n";
            $line = ' '.substr($line, strlen($part));
        }

        return $folded.$line;
    }
}
