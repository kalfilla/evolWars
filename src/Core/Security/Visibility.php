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
            $query->andWhere("(($alias.team IS NULL AND $alias.squad IS NULL) OR EXISTS ($subquery AND (m.team = IDENTITY($alias.team) OR EXISTS (SELECT child.id FROM App\Feature\Teams\Entity\Squad child WHERE child.id = IDENTITY(m.squad) AND child.team = IDENTITY($alias.team)) OR m.squad = IDENTITY($alias.squad) OR (m.role IN ('admin', 'owner') AND EXISTS (SELECT scoped.id FROM App\Feature\Teams\Entity\Squad scoped WHERE scoped.id = IDENTITY($alias.squad) AND scoped.team = IDENTITY(m.team))))))")
                ->setParameter('viewer', $user->id);
            return;
        }
        if ($resource === 'teams') {
            $scope = "(m.team = $alias.id OR EXISTS (SELECT child.id FROM App\Feature\Teams\Entity\Squad child WHERE child.id = IDENTITY(m.squad) AND child.team = $alias.id))";
        } else {
            if ($resource === 'events') {
                $query->leftJoin("$alias.squad", 'visibleSquad');
                $squad = 'visibleSquad';
                $direct = "(m.squad = $squad.id OR m.team = IDENTITY($alias.team)) AND ($alias.status <> 'draft' OR m.role <> 'member')";
            } else {
                $squad = $alias;
                $direct = "m.squad = $squad.id";
            }
            $inherited = "m.team = IDENTITY($squad.team) AND m.role IN ('admin', 'owner')";
            $scope = "($direct) OR ($inherited)";
        }
        $query->andWhere("EXISTS ($subquery AND ($scope))")->setParameter('viewer', $user->id);
    }
}
