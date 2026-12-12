<?php

namespace App\Core\Api;

use App\Core\DateTime\Dates;
use App\Feature\Announcements\Entity\Announcement;
use App\Feature\Events\Entity\Event;
use App\Feature\Teams\Entity\Squad;
use App\Feature\Teams\Entity\Team;
use App\Feature\Users\Entity\User;

/** Shapes generic Doctrine resources into stable JSON response fields. */
final class Representation
{
    public static function of(object $resource, bool $private = false): array
    {
        return match (true) {
            $resource instanceof User => [
                'id' => $resource->id, 'username' => $resource->username, 'displayName' => $resource->displayName,
                'globalRole' => $resource->globalRole,
            ] + ($private ? [
                'email' => $resource->email, 'active' => $resource->active, 'avatar' => $resource->avatar,
                'settings' => (object) $resource->settings, 'hasPassword' => $resource->password !== null,
                'emailVerified' => $resource->emailVerified,
                'firstName' => $resource->firstName, 'lastName' => $resource->lastName, 'secondSurname' => $resource->secondSurname,
                'birthDate' => $resource->birthDate?->format('Y-m-d'), 'address' => $resource->address,
                'province' => $resource->province, 'countryId' => $resource->country?->id,
                'provinceId' => $resource->provinceEntry?->id, 'localityId' => $resource->locality?->id, 'postalCode' => $resource->postalCode,
                'countryName' => $resource->country?->name, 'provinceName' => $resource->provinceEntry?->name, 'localityName' => $resource->locality?->name,
                'phone' => $resource->phone,
                'website' => $resource->website, 'steamId' => $resource->steamId, 'description' => $resource->description,
                'gameAccounts' => array_values(array_map(static fn ($account): array => [
                    'gameId' => $account->game->id, 'gameName' => $account->game->name,
                    'firstLabel' => $account->firstLabel, 'firstValue' => $account->firstValue,
                    'secondLabel' => $account->secondLabel, 'secondValue' => $account->secondValue,
                    'thirdLabel' => $account->thirdLabel, 'thirdValue' => $account->thirdValue,
                ], $resource->gameAccounts->toArray())),
            ] : []),
            $resource instanceof Team => ['id' => $resource->id, 'name' => $resource->name, 'gameIds' => $resource->gameIds, 'defaultServerId' => $resource->defaultServerId, 'serverIds' => $resource->serverIds],
            $resource instanceof Squad => ['id' => $resource->id, 'name' => $resource->name, 'teamId' => $resource->team->id, 'defaultServerId' => $resource->defaultServerId, 'serverIds' => $resource->serverIds, 'teamName' => $resource->team->name],
            $resource instanceof Announcement => [
                'id' => $resource->id, 'title' => $resource->title, 'body' => $resource->body,
                'teamId' => $resource->team?->id, 'priority' => $resource->priority, 'authorId' => $resource->author?->id,
                'squadId' => $resource->squad?->id, 'scopeType' => $resource->squad ? 'squad' : ($resource->team ? 'team' : ($resource->audience() ? 'multiple' : 'global')),
                'teamIds' => self::audienceIds($resource, Team::class), 'squadIds' => self::audienceIds($resource, Squad::class),
                'acknowledgementRequired' => $resource->acknowledgementRequired,
                'priorityId' => $resource->priorityEntry?->id, 'contentType' => $resource->contentType,
                'bodyFormat' => $resource->bodyFormat, 'emailRequested' => $resource->emailRequested,
                'createdAt' => self::date($resource->createdAt), 'expiresAt' => self::date($resource->expiresAt),
            ],
            $resource instanceof Event => [
                'id' => $resource->id,
                'scopes' => array_map(static fn (Team|Squad $scope): array => [
                    'id' => $scope->id, 'kind' => $scope instanceof Squad ? 'squad' : 'team',
                    'name' => $scope->name, 'parentId' => $scope instanceof Squad ? $scope->team->id : null,
                    'parentName' => $scope instanceof Squad ? $scope->team->name : null,
                ], $resource->scopes()),
                'fieldSchema' => $resource->fieldSchema, 'eventFields' => (object) $resource->eventFields,
                'gameId' => $resource->game?->id, 'gameName' => $resource->game?->name,
                'eventTypeId' => $resource->eventType?->id, 'eventTypeName' => $resource->eventType?->name,
                'mapId' => $resource->gameMap?->id, 'serverId' => $resource->venue?->id,
                'difficultyId' => $resource->difficultyEntry?->id, 'difficulty' => $resource->difficultyEntry?->name ?? $resource->difficulty,
                'start' => self::date($resource->startsAt), 'end' => self::date($resource->endsAt),
                'comments' => $resource->comments, 'matchMode' => $resource->matchMode,
                'result' => $resource->roundsWon === null ? null : ['home' => $resource->roundsWon, 'away' => $resource->roundsLost],
                'canRespond' => $resource->status === 'published' && $resource->startsAt > Dates::now(),
                'authorId' => $resource->author?->id, 'title' => $resource->title, 'type' => $resource->type,
                'startsAt' => self::date($resource->startsAt), 'endsAt' => self::date($resource->endsAt),
                'description' => $resource->description, 'opponent' => $resource->opponent,
                'server' => $resource->server, 'map' => $resource->map,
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
    /** @param class-string<Team|Squad> $class */
    private static function audienceIds(Announcement $notice, string $class): array
    {
        $ids = [];
        foreach ($notice->audience() as $scope) {
            if ($scope instanceof $class) {
                $ids[] = $scope->id;
            }
        }
        sort($ids);

        return $ids;
    }

}
