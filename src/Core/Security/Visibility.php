<?php

namespace App\Core\Security;

use App\Feature\Teams\Entity\Membership;
use App\Feature\Users\Entity\User;
use Doctrine\ORM\QueryBuilder;

/** Adds viewer-specific visibility constraints to resource collection queries. */
final class Visibility
{
    public static function apply(QueryBuilder $query, User $user, string $resource, string $alias = 'r'): void
    {
        if (in_array($user->globalRole, ['admin', 'superadmin'], true) || !in_array($resource, ['teams', 'squads', 'events', 'announcements'], true)) {
            return;
        }

        $subquery = 'SELECT m.id FROM '.Membership::class." m WHERE m.user = :viewer AND m.state = 'active'";
        $scope = "m.team = $alias.id";
        if ($resource === 'announcements') {
            $teamMatch = "(visibleTeam.id = IDENTITY(m.team) OR EXISTS (
                SELECT child.id FROM App\Feature\Teams\Entity\Squad child
                WHERE child.id = IDENTITY(m.squad) AND child.team = visibleTeam.id
            ))";
            $squadMatch = "(visibleScope.id = IDENTITY(m.squad)
                OR (m.role IN ('admin', 'owner') AND visibleScope.team = IDENTITY(m.team)))";
            $teamScope = "(visibleTeam MEMBER OF $alias.teams OR visibleTeam.id = IDENTITY($alias.team))";
            $squadScope = "(visibleScope MEMBER OF $alias.squads OR visibleScope.id = IDENTITY($alias.squad))";
            $query->andWhere("(($alias.team IS NULL AND $alias.squad IS NULL AND $alias.teams IS EMPTY AND $alias.squads IS EMPTY)
                OR EXISTS ($subquery AND (
                    EXISTS (SELECT visibleTeam.id FROM App\Feature\Teams\Entity\Team visibleTeam WHERE $teamScope AND $teamMatch)
                    OR EXISTS (SELECT visibleScope.id FROM App\Feature\Teams\Entity\Squad visibleScope WHERE $squadScope AND $squadMatch)
                )))")->setParameter('viewer', $user->id);
            return;
        }
        if ('events' === $resource) {
            $query->andWhere("EXISTS ($subquery AND (
                EXISTS (SELECT eventTeam.id FROM App\Feature\Teams\Entity\Team eventTeam
                    WHERE eventTeam MEMBER OF $alias.teams AND eventTeam.id = IDENTITY(m.team))
                OR EXISTS (SELECT eventSquad.id FROM App\Feature\Teams\Entity\Squad eventSquad
                    WHERE eventSquad MEMBER OF $alias.squads AND
                    (eventSquad.id = IDENTITY(m.squad) OR (eventSquad.team = IDENTITY(m.team) AND m.role IN ('admin', 'owner'))))
                ) AND ($alias.status <> 'draft' OR m.role <> 'member'))")->setParameter('viewer', $user->id);
            return;
        }
        if ($resource === 'teams') {
            $scope = "(m.team = $alias.id OR EXISTS (SELECT child.id FROM App\Feature\Teams\Entity\Squad child WHERE child.id = IDENTITY(m.squad) AND child.team = $alias.id))";
        } else {
            $squad = $alias;
            $direct = "m.squad = $squad.id";
            $inherited = "m.team = IDENTITY($squad.team) AND m.role IN ('admin', 'owner')";
            $scope = "($direct) OR ($inherited)";
        }
        $query->andWhere("EXISTS ($subquery AND ($scope))")->setParameter('viewer', $user->id);
    }
}
