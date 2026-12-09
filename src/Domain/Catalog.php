<?php

namespace App\Domain;

use App\Entity\{CatalogEntry, Event, Squad, Team};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class Catalog
{
    public const KINDS = ['game-type', 'game', 'map', 'event-type', 'server'];

    public function __construct(private EntityManagerInterface $em) {}

    public function entry(mixed $id, string $kind): CatalogEntry
    {
        $entry = $this->em->find(CatalogEntry::class, Input::number($id, $kind, min: 1));
        if (!$entry || $entry->kind !== $kind) {
            throw new BadRequestHttpException('Selecciona un valor válido del maestro.');
        }
        return $entry;
    }

    public function ids(mixed $values, string $kind): array
    {
        if (!is_array($values) || !array_is_list($values) || count($values) > 200) {
            throw new BadRequestHttpException('Selecciona una lista válida del maestro.');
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
        $scope = $event->scope();
        $team = $scope instanceof Team ? $scope : $scope->team;
        $serverIds = $scope instanceof Squad ? array_merge($team->serverIds, $scope->serverIds) : $team->serverIds;
        $catalogFields = array_intersect(['gameId', 'eventTypeId', 'mapId', 'serverId'], array_keys($data));
        if ($event->game && array_intersect(['type', 'map', 'server'], array_keys($data))) {
            throw new BadRequestHttpException('Selecciona el tipo de evento, mapa y servidor en sus maestros.');
        }
        if (!$catalogFields && (!$creating || !$team->gameIds)) {
            return;
        }

        $game = $this->entry($data['gameId'] ?? $event->game?->id, 'game');
        if (!in_array($game->id, $team->gameIds, true)) {
            throw new BadRequestHttpException('El juego no está asignado al team.');
        }
        $type = $this->entry($data['eventTypeId'] ?? $event->eventType?->id, 'event-type');
        if ($type->parent !== $game->parent) {
            throw new BadRequestHttpException('El tipo de evento no corresponde al juego.');
        }
        $mapId = array_key_exists('mapId', $data) ? $data['mapId'] : $event->gameMap?->id;
        $map = $mapId === null ? null : $this->entry($mapId, 'map');
        if ($map && $map->parent !== $game) {
            throw new BadRequestHttpException('El mapa no corresponde al juego.');
        }
        $serverId = array_key_exists('serverId', $data) ? $data['serverId'] : $event->venue?->id;
        $server = $serverId === null ? null : $this->entry($serverId, 'server');
        if ($server && !in_array($server->id, $serverIds, true)) {
            throw new BadRequestHttpException('El servidor no está asignado al team ni al squad.');
        }
        if ($event->roundsWon !== null && $type->code !== 'war') {
            throw new BadRequestHttpException('Un encuentro con resultado debe conservar su tipo.');
        }
        $event->game = $game;
        $event->eventType = $type;
        $event->gameMap = $map;
        $event->venue = $server;
        $event->type = $type->code;
        $event->map = $map?->name ?? '';
        $event->server = $server?->name ?? '';
    }
}
