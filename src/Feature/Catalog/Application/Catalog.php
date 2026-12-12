<?php

namespace App\Feature\Catalog\Application;

use App\Core\Api\Input;
use App\Feature\Catalog\Entity\CatalogEntry;
use App\Feature\Events\Entity\Event;
use App\Feature\Teams\Entity\Squad;
use App\Feature\Teams\Entity\Team;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/** Loads validated master catalog values used by event and team editors. */
final class Catalog
{
    public const KINDS = ['game-type', 'game', 'map', 'event-type', 'server', 'difficulty', 'priority', 'country', 'province', 'locality'];

    public function __construct(private EntityManagerInterface $em) {}

    public function entry(mixed $id, string $kind): CatalogEntry
    {
        $entry = $this->em->find(CatalogEntry::class, Input::number($id, $kind, min: 1));
        if (!$entry || $entry->kind !== $kind) {
            throw new BadRequestHttpException('Choose a valid catalog entry.');
        }
        return $entry;
    }

    public function ids(mixed $values, string $kind): array
    {
        if (!is_array($values) || !array_is_list($values) || count($values) > 200) {
            throw new BadRequestHttpException('Choose a valid catalog list.');
        }
        $entries = array_map(fn ($value) => $this->entry($value, $kind), $values);
        usort($entries, static fn (CatalogEntry $first, CatalogEntry $second) => $first->id <=> $second->id);
        foreach ($entries as $entry) {
            $this->em->refresh($entry, LockMode::PESSIMISTIC_READ);
        }
        return array_values(array_unique(array_column($entries, 'id')));
    }

    public function apply(Event $event, array $data, bool $creating): void
    {
        $gameLists = $serverLists = $defaults = [];
        foreach ($event->scopes() as $scope) {
            $team = $scope instanceof Team ? $scope : $scope->team;
            $gameLists[] = $team->gameIds;
            $serverLists[] = $scope instanceof Squad ? [...$team->serverIds, ...$scope->serverIds] : $team->serverIds;
            $defaults[] = $scope->defaultServerId ?? $team->defaultServerId;
        }
        $gameIds = array_intersect(...$gameLists);
        $serverIds = array_intersect(...$serverLists);
        $default = count(array_unique($defaults, SORT_REGULAR)) === 1 ? $defaults[0] : null;
        $catalogFields = array_intersect(['gameId', 'eventTypeId', 'mapId', 'serverId'], array_keys($data));
        if (array_key_exists('difficultyId', $data)) {
            $event->difficultyEntry = $data['difficultyId'] === null ? null : $this->entry($data['difficultyId'], 'difficulty');
        }
        if ($event->game && array_intersect(['type', 'map', 'server'], array_keys($data))) {
            throw new BadRequestHttpException('Choose the event type, map, and server from their catalogs.');
        }
        if (!$catalogFields && (!$creating || !$gameIds && count($gameLists) === 1)) {
            return;
        }

        $game = $this->entry($data['gameId'] ?? $event->game?->id, 'game');
        if (!in_array($game->id, $gameIds, true)) {
            throw new BadRequestHttpException('The game is not assigned to this team.');
        }
        $type = $this->entry($data['eventTypeId'] ?? $event->eventType?->id, 'event-type');
        if ($type->parent !== $game->parent) {
            throw new BadRequestHttpException('The event type does not belong to this game.');
        }
        $mapId = array_key_exists('mapId', $data) ? $data['mapId'] : $event->gameMap?->id;
        $map = $mapId === null ? null : $this->entry($mapId, 'map');
        if ($map && $map->parent !== $game) {
            throw new BadRequestHttpException('The map does not belong to this game.');
        }
        $serverId = array_key_exists('serverId', $data) ? $data['serverId'] : ($event->venue?->id ?? ($creating ? $default : null));
        $server = $serverId === null ? null : $this->entry($serverId, 'server');
        if ($server && !in_array($server->id, $serverIds, true)) {
            throw new BadRequestHttpException('The server is not assigned to this team or squad.');
        }
        $gameChanged = $event->game !== $game;
        $event->game = $game;
        $event->eventType = $type;
        $event->gameMap = $map;
        $event->venue = $server;
        $event->type = $type->code;
        if ($map || $gameChanged || array_key_exists('mapId', $data)) {
            $event->map = $map?->name ?? '';
        }
        if ($server || array_key_exists('serverId', $data)) {
            $event->server = $server?->name ?? '';
        }
    }
}
