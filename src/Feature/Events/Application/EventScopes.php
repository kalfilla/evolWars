<?php

declare(strict_types=1);

namespace App\Feature\Events\Application;

use App\Feature\Events\Entity\Event;
use App\Feature\Teams\Entity\Squad;
use App\Feature\Teams\Entity\Team;
use Doctrine\ORM\EntityManagerInterface;

/** Composes scope predicates without joining to-many associations into paginated results. */
final class EventScopes
{
    /** The alias and parameter names are supplied by the owning query. */
    public static function matches(string $alias, string $kind, string $parameter, bool $includeChildren = true): string
    {
        $teamAlias = $parameter.'Team';
        $squadAlias = $parameter.'Squad';
        $team = Team::class;
        $squad = Squad::class;
        $squadMatch = "EXISTS (SELECT $squadAlias.id FROM $squad $squadAlias WHERE $squadAlias MEMBER OF $alias.squads";
        if ('squad' === $kind) {
            return "$squadMatch AND $squadAlias.id IN (:$parameter))";
        }

        $direct = "EXISTS (SELECT $teamAlias.id FROM $team $teamAlias WHERE $teamAlias MEMBER OF $alias.teams AND $teamAlias.id IN (:$parameter))";
        if (!$includeChildren) {
            return $direct;
        }
        $children = "$squadMatch AND IDENTITY($squadAlias.team) IN (:$parameter))";

        return "($direct OR $children)";
    }

    public static function hasEvents(EntityManagerInterface $em, Team|Squad $scope): bool
    {
        return (bool) $em->getRepository(Event::class)->createQueryBuilder('event')
            ->select('COUNT(event.id)')
            ->where(self::matches('event', $scope instanceof Team ? 'team' : 'squad', 'selectedScope', false))
            ->setParameter('selectedScope', [$scope->id])
            ->getQuery()->getSingleScalarResult();
    }
}
