<?php

declare(strict_types=1);

namespace App\Feature\Events\Application;

use App\Core\Api\Input;
use App\Core\DateTime\Dates;
use App\Feature\Calendar\Application\OpenSeries;
use App\Feature\Catalog\Application\Catalog;
use App\Feature\Events\Entity\Event;
use App\Feature\Users\Entity\User;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** Applies scheduling values and creates the occurrences owned by one event. */
final class SaveEvent
{
    public function __construct(
        private readonly Catalog $catalog,
        private readonly GameFields $fields,
        private readonly Recurrence $recurrence,
        private readonly OpenSeries $series,
    ) {}

    public function apply(Event $event, array $data, bool $creating, User $author): array
    {
        foreach (['start' => 'startsAt', 'end' => 'endsAt'] as $alias => $field) {
            if (array_key_exists($alias, $data)) {
                $data[$field] ??= $data[$alias];
                unset($data[$alias]);
            }
        }
        if (($data['recurrence'] ?? null) === null) {
            unset($data['recurrence']);
        }
        Input::only($data, ['gameId', 'eventTypeId', 'mapId', 'serverId', 'difficultyId', 'title', 'type', 'startsAt', 'endsAt', 'description', 'comments', 'opponent', 'server', 'map', 'matchMode', 'eventFields', ...($creating ? ['recurrence'] : [])]);
        if (!$creating && $event->status === 'cancelled') {
            throw new ConflictHttpException('The event is cancelled.');
        }
        if ($creating) {
            $event->author = $author;
        }
        if ($creating || array_key_exists('title', $data)) {
            $event->title = Input::text($data['title'] ?? null, 'title', 160);
        }
        if (($creating && !isset($data['eventTypeId'])) || array_key_exists('type', $data)) {
            $type = Input::choice($data['type'] ?? null, 'type', ['war', 'training', 'other']);
            $event->type = $type;
        }
        foreach (['description' => 10000, 'comments' => 10000, 'opponent' => 160, 'server' => 255, 'map' => 160] as $field => $limit) {
            if (array_key_exists($field, $data)) {
                $event->$field = Input::text($data[$field], $field, $limit, 0);
            }
        }
        $previousGame = $event->game;
        $this->catalog->apply($event, $data, $creating);
        if ($creating || $event->game !== $previousGame) {
            $event->fieldSchema = $event->game?->eventFields ?? [];
            $event->eventFields = [];
            if (null !== $event->roundsWon && $event->game !== $previousGame) {
                throw new ConflictHttpException('An event with a recorded result cannot change games.');
            }
        }
        if ($creating || $event->game !== $previousGame || array_key_exists('eventFields', $data)) {
            $event->eventFields = $this->fields->values($event->fieldSchema, 'event', $event->eventFields, $data['eventFields'] ?? []);
        }
        if (array_key_exists('matchMode', $data)) {
            $event->matchMode = null === $data['matchMode'] ? null : Input::choice($data['matchMode'], 'matchMode', ['official', 'pcw']);
        }
        if (null !== $event->matchMode && (
            !in_array($event->game?->code, ['CS2', 'CS:GO', 'CS:Source'], true)
            || $event->type !== ('pcw' === $event->matchMode ? 'training' : 'war')
        )) {
            throw new BadRequestHttpException('Match mode must agree with the Counter-Strike event type.');
        }
        if ($event->roundsWon !== null && !$event->canRecordResult()) {
            throw new ConflictHttpException('An event with a recorded result must remain eligible for results.');
        }
        $localStart = null;
        foreach (['startsAt', 'endsAt'] as $field) {
            if ($creating || array_key_exists($field, $data)) {
                $date = Dates::parse($data[$field] ?? null);
                $event->$field = Dates::utc($date);
                if ($field === 'startsAt') {
                    $localStart = $date;
                }
            }
        }
        if ($event->startsAt >= $event->endsAt) {
            throw new BadRequestHttpException('The event end time must be after its start time.');
        }
        $event->updatedAt = Dates::now();
        ++$event->revision;
        if (!array_key_exists('recurrence', $data)) {
            return [];
        }
        if (!is_array($data['recurrence']) || array_is_list($data['recurrence'])) {
            throw new BadRequestHttpException('recurrence must be an object.');
        }
        $rule = $data['recurrence'];
        if (array_key_exists('days', $rule)) {
            $rule['weekdays'] ??= $rule['days'];
            unset($rule['days']);
        }
        $event->series = bin2hex(random_bytes(16));
        if (!isset($rule['until']) && !isset($rule['count'])) {
            $this->series->configure($event, $localStart, $rule);
            return [];
        }
        $dates = $this->recurrence->dates($localStart, $rule);
        $duration = $event->startsAt->diff($event->endsAt);
        $instances = [];
        foreach (array_slice($dates, 1) as $date) {
            $instance = clone $event;
            $instance->startsAt = Dates::utc($date);
            $instance->endsAt = $instance->startsAt->add($duration);
            $instances[] = $instance;
        }
        return $instances;
    }

}
