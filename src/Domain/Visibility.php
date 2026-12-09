<?php

namespace App\Domain;

use App\Entity\{Membership, User};
use Doctrine\ORM\QueryBuilder;

final class Visibility
{
    public static function apply(QueryBuilder $query, User $user, string $resource, string $alias = 'r'): void
    {
        if (in_array($user->globalRole, ['admin', 'superadmin'], true) || !in_array($resource, ['teams', 'squads', 'events'], true)) {
            return;
        }

        $subquery = 'SELECT m.id FROM '.Membership::class." m WHERE m.user = :viewer AND m.state = 'active'";
        $scope = "m.team = $alias.id";
        if ($resource !== 'teams') {
            if ($resource === 'events') {
                $query->join("$alias.squad", 'visibleSquad');
                $squad = 'visibleSquad';
                $direct = "m.squad = $squad.id AND ($alias.status <> 'draft' OR m.role <> 'member')";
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
