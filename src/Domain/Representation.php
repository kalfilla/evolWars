<?php

namespace App\Domain;

use App\Entity\{Announcement, Event, Squad, Team, User};

final class Representation
{
    public static function of(object $resource, bool $private = false): array
    {
        return match (true) {
            $resource instanceof User => [
                'id' => $resource->id, 'username' => $resource->username, 'displayName' => $resource->displayName,
                'globalRole' => $resource->globalRole,
            ] + ($private ? ['email' => $resource->email, 'active' => $resource->active] : []),
            $resource instanceof Team => ['id' => $resource->id, 'name' => $resource->name],
            $resource instanceof Squad => ['id' => $resource->id, 'name' => $resource->name, 'teamId' => $resource->team->id],
            $resource instanceof Announcement => [
                'id' => $resource->id, 'title' => $resource->title, 'body' => $resource->body,
                'priority' => $resource->priority, 'authorId' => $resource->author?->id,
                'createdAt' => self::date($resource->createdAt), 'expiresAt' => self::date($resource->expiresAt),
            ],
            $resource instanceof Event => [
                'id' => $resource->id, 'squadId' => $resource->squad->id, 'teamId' => $resource->squad->team->id,
                'teamName' => $resource->squad->team->name, 'squadName' => $resource->squad->name,
                'start' => self::date($resource->startsAt), 'end' => self::date($resource->endsAt),
                'category' => $resource->difficulty, 'comments' => $resource->comments,
                'result' => $resource->roundsWon === null ? null : ['home' => $resource->roundsWon, 'away' => $resource->roundsLost],
                'canRespond' => $resource->status === 'published' && $resource->startsAt > Dates::now(),
                'authorId' => $resource->author?->id, 'title' => $resource->title, 'type' => $resource->type,
                'startsAt' => self::date($resource->startsAt), 'endsAt' => self::date($resource->endsAt),
                'description' => $resource->description, 'opponent' => $resource->opponent,
                'difficulty' => $resource->difficulty, 'server' => $resource->server, 'map' => $resource->map,
                'status' => $resource->status, 'seriesId' => $resource->series,
                'updatedAt' => self::date($resource->updatedAt), 'roundsWon' => $resource->roundsWon, 'roundsLost' => $resource->roundsLost,
            ],
        };
    }

    public static function date(?\DateTimeImmutable $date): ?string
    {
        if ($date === null) {
            return null;
        }
        $utc = Dates::utc($date);

        return $utc->format($utc->format('u') === '000000' ? DATE_ATOM : 'Y-m-d\TH:i:s.uP');
    }
}
