<?php

namespace App\Core\Api;

use App\Core\DateTime\Dates;
use App\Core\Security\Visibility;
use App\Feature\Announcements\Entity\Announcement;
use App\Feature\Events\Entity\Event;
use App\Feature\Events\Application\EventScopes;
use App\Feature\Teams\Entity\Squad;
use App\Feature\Teams\Entity\Team;
use App\Feature\Users\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\{BadRequestHttpException, NotFoundHttpException};

/** Composes parameterized, permission-aware collection queries for generic resources. */
final class Resources
{
    public const CLASSES = [
        'users' => User::class, 'teams' => Team::class, 'squads' => Squad::class,
        'announcements' => Announcement::class, 'events' => Event::class,
    ];

    public const FILTERS = [
        'users' => ['username' => 'text', 'search' => 'text', 'globalRole' => 'text'],
        'teams' => ['name' => 'text'],
        'squads' => ['name' => 'text', 'teamId' => 'id'],
        'announcements' => ['priority' => 'int', 'active' => 'bool', 'includeDismissed' => 'bool'],
        'events' => ['squadId' => 'id', 'teamId' => 'id', 'type' => 'text', 'status' => 'text', 'seriesId' => 'text'],
    ];

    public const SORT = [
        'users' => ['username', 'displayName'],
        'teams' => ['name'],
        'squads' => ['name'],
        'announcements' => ['createdAt', 'expiresAt', 'priority', 'title'],
        'events' => ['startsAt', 'endsAt', 'title', 'type'],
    ];

    public function __construct(private EntityManagerInterface $em) {}

    public function find(string $class, int $id): object
    {
        return $this->em->find($class, $id) ?? throw new NotFoundHttpException();
    }

    public function list(string $resource, Request $request, User $viewer): array
    {
        $params = $request->query->all();
        $dateField = match ($resource) {
            'events' => 'startsAt',
            'announcements' => 'createdAt',
            default => null,
        };
        $filters = self::FILTERS[$resource];
        Input::only($params, ['page', 'limit', 'sort', 'order', 'ciai', ...array_keys($filters), ...($dateField ? ['start', 'end'] : [])]);
        // Text search is case- and accent-insensitive by default for consistent user-facing filtering.
        $ciai = Input::choice($params['ciai'] ?? 'true', 'ciai', ['true', 'false']) === 'true';
        $page = Input::queryInt($params['page'] ?? '1', 'page', 1000000);
        $limit = Pagination::limit($params['limit'] ?? null);
        $sort = Input::text($params['sort'] ?? ($dateField ?? 'id'), 'sort', 30);
        $descending = str_starts_with($sort, '-');
        $sort = ltrim($sort, '-');
        if ($resource === 'events' && $sort === 'start') {
            $sort = 'startsAt';
        }
        $sort = Input::choice($sort, 'sort', ['id', ...self::SORT[$resource]]);
        $direction = Input::choice(strtolower(Input::text($params['order'] ?? ($descending ? 'desc' : 'asc'), 'order', 4)), 'order', ['asc', 'desc']);
        $query = $this->em->getRepository(self::CLASSES[$resource])->createQueryBuilder('r');
        Visibility::apply($query, $viewer, $resource);
        if ($resource === 'users' && !in_array($viewer->globalRole, ['admin', 'superadmin'], true)) {
            $query->andWhere('r.active = true');
        }
        if ($resource === 'announcements' && ($params['includeDismissed'] ?? null) !== 'true') {
            $query->andWhere('NOT EXISTS (SELECT rr.id FROM App\Feature\Announcements\Entity\ReadReceipt rr WHERE rr.announcement = r AND rr.user = :reader AND rr.hiddenAt IS NOT NULL)')
                ->setParameter('reader', $viewer);
        }
        foreach ($filters as $field => $type) {
            if (!array_key_exists($field, $params)) {
                continue;
            }
            $value = match ($type) {
                'id' => Input::queryInt($params[$field], $field, 2147483647),
                'int' => Input::queryInt($params[$field], $field, 2, 0),
                'bool' => Input::choice($params[$field], $field, ['true', 'false']),
                default => Input::text($params[$field], $field, 254),
            };
            if ($field === 'includeDismissed') {
                continue;
            }
            $expression = match ($field) {
                'squadId' => 'IDENTITY(r.squad)',
                'teamId' => 'IDENTITY(r.team)',
                'seriesId' => 'r.series',
                default => 'r.'.$field,
            };
            if ($field === 'search') {
                $needle = '%'.strtr($ciai ? mb_strtolower($value) : $value, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $username = $ciai ? 'UNACCENT(LOWER(r.username))' : 'r.username';
                $displayName = $ciai ? 'UNACCENT(LOWER(r.displayName))' : 'r.displayName';
                $query->andWhere("($username LIKE :search ESCAPE '!' OR $displayName LIKE :search ESCAPE '!')")
                    ->andWhere('r.active = true')->setParameter('search', $needle);
                continue;
            }
            if ($field === 'active') {
                $query->andWhere($value === 'true' ? '(r.expiresAt IS NULL OR r.expiresAt > :now)' : 'r.expiresAt <= :now')
                    ->setParameter('now', Dates::now());
                continue;
            }
            if ('events' === $resource && in_array($field, ['teamId', 'squadId'], true)) {
                $query->andWhere(EventScopes::matches('r', 'teamId' === $field ? 'team' : 'squad', $field))
                    ->setParameter($field, [$value]);
                continue;
            }
            if ($type === 'text' && $ciai) {
                $query->andWhere("UNACCENT(LOWER($expression)) = UNACCENT(LOWER(:$field))")->setParameter($field, $value);
            } else {
                $query->andWhere("$expression = :$field")->setParameter($field, $value);
            }
        }
        self::range($query, $params, 'r.'.$dateField, $resource === 'events' ? 'r.endsAt' : null);

        $total = (int) (clone $query)->select('COUNT(r.id)')->getQuery()->getSingleScalarResult();
        $items = $query->orderBy('r.'.$sort, strtoupper($direction));
        if ($sort !== 'id') {
            $items->addOrderBy('r.id', 'ASC');
        }

        return [
            'items' => $items->setFirstResult(($page - 1) * $limit)->setMaxResults($limit)->getQuery()->getResult(),
            'page' => $page, 'limit' => $limit, 'total' => $total, 'pages' => Pagination::pages($total, $limit),
        ];
    }

    public static function range(\Doctrine\ORM\QueryBuilder $query, array $params, string $field, ?string $ends = null): void
    {
        $start = isset($params['start']) ? Dates::utc(Dates::parse($params['start'])) : null;
        $end = isset($params['end']) ? Dates::utc(Dates::parse($params['end'])) : null;
        if ($start && $end && $start >= $end) {
            throw new BadRequestHttpException('start must be earlier than end.');
        }
        if ($start) {
            $query->andWhere($ends ? "$ends > :start" : "$field >= :start")->setParameter('start', $start);
        }
        if ($end) {
            $query->andWhere("$field < :end")->setParameter('end', $end);
        }
    }
}
