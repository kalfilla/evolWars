<?php

namespace App\Controller;

use App\Domain\{Dates, Resources};
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/** Generates the OpenAPI contract used by the SPA and Swagger UI. */
final class DocumentationController
{
    private const TEXT = ['type' => 'string'];
    private const INT = ['type' => 'integer'];
    private const BOOL = ['type' => 'boolean'];
    private const DATE = ['type' => 'string', 'format' => 'date-time', 'pattern' => Dates::PATTERN];
    private const JSON = 'application/json';

    #[Route('/api/doc.json', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        $text = self::TEXT;
        $int = self::INT;
        $bool = self::BOOL;
        $date = self::DATE;
        $role = $this->enum(['member', 'war-arranger', 'admin', 'owner']);
        $attendance = $this->enum(['confirmed', 'declined', 'tentative']);
        $type = $this->enum(['war', 'training', 'other']);
        $status = $this->enum(['draft', 'published', 'cancelled']);
        $recurrence = $this->object([
            'frequency' => $this->enum(['weekly', 'biweekly', 'monthly', 'yearly']),
            'interval' => $int + ['minimum' => 1, 'maximum' => 52],
            'weekdays' => $this->array($int + ['minimum' => 1, 'maximum' => 7]),
            'monthDays' => $this->array($int + ['minimum' => 1, 'maximum' => 31]),
            'monthPosition' => $int + ['minimum' => -1, 'maximum' => 5],
            'count' => $int + ['minimum' => 1, 'maximum' => 260], 'until' => $date,
            'timeZone' => $text + ['example' => 'Europe/Madrid'],
        ], ['frequency']) + ['description' => 'Without count or until, the recurrence has no end date.'];
        $nullableDate = ['anyOf' => [$date, ['type' => 'null']]];
        $nullableInt = ['type' => ['integer', 'null']];
        $nullableText = ['type' => ['string', 'null']];
        $personal = array_fill_keys(['firstName', 'lastName', 'address', 'province', 'phone', 'website', 'steamId', 'description'], $nullableText)
            + ['birthDate' => $nullableText + ['format' => 'date']];
        $user = $this->object([
            'id' => $int, 'username' => $text, 'displayName' => $text, 'email' => $text,
            'globalRole' => $this->enum(['member', 'admin', 'superadmin']), 'active' => $bool, 'settings' => $this->object(['theme' => $this->enum(['light', 'dark']), 'density' => $this->enum(['compact', 'standard', 'comfortable']), 'eventsView' => $this->enum(['list', 'calendar'])]), 'avatar' => ['type' => ['string', 'null'], 'description' => 'Square 256 × 256 JPEG image encoded as a data URL.'],
            'hasPassword' => $bool,
        ] + $personal, ['id', 'username', 'displayName', 'globalRole']);
        $membership = $this->object([
            'id' => $int, 'userId' => $int, 'teamId' => $nullableInt, 'squadId' => $nullableInt,
            'role' => $role, 'state' => $this->enum(['invited', 'active']), 'username' => $text,
        ]);
        $notice = ['title' => $text, 'teamId' => $nullableInt, 'body' => $text, 'priority' => $int + ['minimum' => 0, 'maximum' => 2], 'expiresAt' => $nullableDate];
        $event = [
            'gameId' => $nullableInt, 'eventTypeId' => $nullableInt, 'mapId' => $nullableInt, 'serverId' => $nullableInt,
            'difficultyId' => $nullableInt, 'difficulty' => $text,
            'title' => $text, 'type' => $type, 'startsAt' => $date, 'endsAt' => $date,
            'description' => $text, 'comments' => $text, 'opponent' => $text, 'server' => $text, 'map' => $text,
        ];
        $profile = $user;
        $profile['properties']['role'] = $user['properties']['globalRole'];
        $profile['properties']['memberships'] = $this->array($membership);
        $tokens = $this->object([
            'accessToken' => $text, 'refreshToken' => $text, 'tokenType' => $text, 'expiresIn' => $int, 'user' => $profile,
        ], ['accessToken', 'tokenType', 'expiresIn', 'user']);
        $catalog = ['kind' => $this->enum(\App\Domain\Catalog::KINDS), 'name' => $text, 'code' => $text, 'parentId' => $nullableInt];
        $entry = $this->object(['id' => $int] + $catalog);
        $paths = [
            '/changelog' => ['get' => $this->op('Read version and Markdown changelog',
                $this->object(['version' => $text, 'markdown' => $text], ['version', 'markdown']), public: true)],
            '/catalog' => [
                'get' => $this->op('List catalog entries', $this->array($entry)),
                'post' => $this->op('Create catalog entry', $entry, $this->object($catalog, ['kind', 'name']), 201),
            ],
            '/catalog/{id}' => [
                'patch' => $this->op('Update catalog entry', $entry, $this->object($catalog)),
                'delete' => $this->op('Delete catalog entry', code: 204),
            ],
        ];
        $servers = ['serverIds' => $this->array($int)];
        $teamSettings = ['gameIds' => $this->array($int)] + $servers;
        $shapes = [
            'users' => [$user, array_diff_key($user['properties'], ['id' => true, 'hasPassword' => true]) + [
                'password' => $text + ['writeOnly' => true], 'currentPassword' => $text + ['writeOnly' => true], 'googleSubject' => ['type' => ['string', 'null']],
            ], ['username', 'email']],
            'teams' => [$this->object(['id' => $int, 'name' => $text, 'standalone' => $bool, 'hasEvents' => $bool, 'hasOrganizers' => $bool] + $teamSettings), ['name' => $text] + $teamSettings, ['name']],
            'squads' => [$this->object(['id' => $int, 'name' => $text, 'teamId' => $int] + $servers), ['name' => $text, 'teamId' => $int] + $servers, ['name', 'teamId']],
            'announcements' => [$this->object($notice + [
                'id' => $int, 'authorId' => $nullableInt, 'createdAt' => $date, 'seenAt' => $nullableDate, 'readAt' => $nullableDate,
                'hiddenAt' => $nullableDate, 'active' => $bool,
            ]), $notice, ['title', 'body']],
            'events' => [$this->object($event + [
                'id' => $int, 'teamId' => $int, 'squadId' => $nullableInt, 'authorId' => $nullableInt, 'seriesId' => ['type' => ['string', 'null']],
                'status' => $status, 'updatedAt' => $date, 'attendance' => ['anyOf' => [$attendance, ['type' => 'null']]],
                'roundsWon' => $nullableInt, 'roundsLost' => $nullableInt, 'selected' => $bool,
                'lineup' => $this->array($this->object(['userId' => $int, 'displayName' => $text])), 'occurrenceIds' => $this->array($int),
                'start' => $date, 'end' => $date, 'comments' => $text, 'canRespond' => $bool,
                'teamName' => $text, 'squadName' => ['type' => ['string', 'null']], 'gameName' => ['type' => ['string', 'null']], 'eventTypeName' => ['type' => ['string', 'null']], 'result' => ['type' => ['object', 'null']],
            ]), $event + ['squadId' => $int, 'teamId' => $int], ['title', 'type', 'startsAt', 'endsAt']],
        ];
        $dates = ['start' => $date, 'end' => $date];
        foreach ($shapes as $name => [$output, $input, $required]) {
            $filter = ['sort' => $this->enum(['id', ...Resources::SORT[$name]]), 'order' => $this->enum(['asc', 'desc'])];
            foreach (Resources::FILTERS[$name] as $field => $kind) {
                $filter[$field] = match ($kind) {
                    'id', 'int' => $int, 'bool' => $bool, default => $text,
                };
            }
            if (in_array($name, ['announcements', 'events'], true)) {
                $filter += $dates;
            }
            $paths["/$name"] = [
                'get' => $this->op('List '.$name, $this->page($output), query: $this->pagination() + $filter),
                'post' => $this->op('Create '.$name, $output, $this->object($input + ($name === 'events' ? ['recurrence' => $recurrence] : []), $required)
                    + ($name === 'events' ? ['oneOf' => [['required' => ['teamId']], ['required' => ['squadId']]]] : []), 201),
            ];
            $paths["/$name/{id}"] = [
                'get' => $this->op('Read '.$name, $output),
                'patch' => $this->op('Update '.$name, $output, $this->object($input)),
                'put' => $this->op('Replace '.$name, $output, $this->object($input)),
                'delete' => $this->op('Delete '.$name, code: 204),
            ];
        }
        $paths['/teams/{id}/convert-to-squad']['post'] = $this->op('Convert a standalone team into a new squad',
            $shapes['squads'][0], $this->object(['name' => $text, 'teamId' => $int]), 201);
        $paths['/squads/{id}/convert-to-team']['post'] = $this->op('Convert a squad into a standalone team',
            $shapes['teams'][0], $this->object(['name' => $text]), 201);
        foreach (['teams', 'squads'] as $scope) {
            $paths["/$scope/{id}/memberships"]['get'] = $this->op('List memberships', $this->page($membership), query: $this->pagination() + [
                'role' => $role, 'state' => $membership['properties']['state'], 'order' => $this->enum(['asc', 'desc']),
            ]);
            $paths["/$scope/{id}/memberships/{userId}"] = [
                'put' => $this->op('Assign a role or invite a member', $membership, $this->object(['role' => $role, 'invite' => $bool], ['role'])),
                'delete' => $this->op('Remove a membership', code: 204),
            ];
            $invitation = $this->op('Accept or reject an invitation', $membership, $this->object([
                'decision' => $this->enum(['accepted', 'declined']),
            ], ['decision']));
            $invitation['responses']['204'] = ['description' => 'Invitation rejected'];
            $paths["/$scope/{id}/invitation"]['post'] = $invitation;
        }

        $paths['/invitations']['get'] = $this->op('List my invitations', $this->page($membership), query: $this->pagination());
        $paths['/auth/login']['post'] = $this->op('Log in', $tokens, $this->object([
            'username' => $text, 'password' => $text + ['writeOnly' => true], 'remember' => $bool,
        ], ['username', 'password']), public: true);
        $paths['/auth/google']['post'] = $this->op('Authenticate with the Google OIDC identity linked to this account', $tokens, $this->object([
            'idToken' => $text + ['writeOnly' => true], 'remember' => $bool,
        ], ['idToken']), public: true);
        $paths['/auth/refresh']['post'] = $this->op('Rotate the refresh token', $tokens, $this->object([
            'refreshToken' => $text + ['writeOnly' => true],
        ], ['refreshToken']), public: true);
        $paths['/auth/logout']['post'] = $this->op('Revoke the refresh token', input: $this->object(['refreshToken' => $text]), code: 204, public: true);
        $paths['/auth/me']['get'] = $this->op('Read my account and memberships', $profile);
        $paths['/announcements/{id}/read']['put'] = $this->op('Mark an announcement as read', $this->object(['seenAt' => $date, 'readAt' => $date]));
        $paths['/announcements/{id}/dismiss']['put'] = $this->op('Hide a read announcement', $this->object(['hiddenAt' => $date]));
        $paths['/announcements/{id}/reads']['get'] = $this->op('List current read receipts', $this->page($this->object([
            'username' => $text, 'userId' => $int, 'seenAt' => $date, 'readAt' => $date, 'hiddenAt' => $nullableDate,
        ])), query: $this->pagination());
        $paths['/announcements/{id}/reads/{userId}']['delete'] = $this->op('Reset an individual read receipt', code: 204);
        $paths['/announcements/{id}/read-history']['get'] = $this->op('Read announcement history', $this->page($this->object([
            'userId' => $nullableInt, 'actorId' => $nullableInt, 'username' => $text, 'actor' => $text, 'action' => $this->enum(['seen', 'reset']), 'occurredAt' => $date,
        ])), query: $this->pagination() + $dates + ['userId' => $int, 'username' => $text, 'action' => $text, 'order' => $text]);
        $paths['/events/{id}/attendance'] = [
            'get' => $this->op('List attendance and the published lineup', $this->page($this->object([
                'userId' => $int, 'status' => ['anyOf' => [$attendance, ['type' => 'null']]], 'selected' => $bool, 'updatedAt' => $date,
            ])), query: $this->pagination() + ['status' => $attendance]),
            'put' => $this->op('Respond to an event', $this->object(['status' => $attendance, 'updatedAt' => $date]), $this->object(['status' => $attendance], ['status'])),
        ];
        $paths['/events/{id}/publish']['post'] = $this->op('Publish the event lineup', $shapes['events'][0], $this->object([
            'lineup' => $this->array($int), 'series' => $bool,
        ]));
        $player = $this->object([
            'userId' => $int, 'frags' => $int, 'deaths' => $int, 'firstFrags' => $nullableInt,
            'firstDeaths' => $nullableInt, 'secondFrags' => $nullableInt, 'secondDeaths' => $nullableInt,
        ], ['userId', 'frags', 'deaths']);
        $result = $this->object(['roundsWon' => $int, 'roundsLost' => $int, 'players' => $this->array($player)], ['roundsWon', 'roundsLost']);
        $paths['/events/{id}/result'] = [
            'get' => $this->op('Read an event result', $result),
            'put' => $this->op('Create or replace an event result', $result, $result),
        ];
        $paths['/calendar/token'] = [
            'post' => $this->op('Generate or rotate a calendar subscription URL', $this->object(['url' => $text]), code: 201),
            'delete' => $this->op('Revoke the calendar subscription URL', code: 204),
        ];
        $paths['/calendar/feed/{userToken}.ics']['get'] = $this->op('Subscribe to the personal calendar', $text, public: true, mime: 'text/calendar');
        $paths['/events/{id}/ics']['get'] = $this->op('Download an event as iCalendar', $text, mime: 'text/calendar');
        foreach (['users', 'squads', 'teams'] as $scope) {
            $counts = array_fill_keys(['played', 'wins', 'losses', 'draws', 'eligibleEvents', 'responses', 'confirmed', 'declined', 'appearances', 'calledSlots', 'playedSlots', 'frags', 'deaths', 'fragDifference'], $int);
            $ratios = array_fill_keys(['confirmationRatio', 'participationRatio', 'winRatio', 'fragDeathRatio'], ['type' => ['number', 'null']]);
            $paths["/stats/$scope/{id}"]['get'] = $this->op('Read aggregate statistics', $this->object($counts + $ratios + [
                'scope' => $text, 'id' => $int,
                'ranking' => $this->array($this->object(['userId' => $int, 'username' => $text, 'frags' => $int, 'deaths' => $int, 'difference' => $int, 'ratio' => ['type' => 'number'], 'appearances' => $int])),
                'matches' => $this->array($this->object(['eventId' => $int, 'title' => $text, 'date' => $date, 'type' => $type, 'roundsWon' => $int, 'roundsLost' => $int])),
                'evolution' => $this->array($this->object(['eventId' => $int, 'date' => $date, 'title' => $text, 'roundsWon' => $nullableInt, 'roundsLost' => $nullableInt, 'frags' => $int, 'deaths' => $int])),
            ]), query: $dates + ['type' => $type, 'squadId' => $int, 'teamId' => $int]);
        }
        foreach ($paths as $path => &$methods) {
            preg_match_all('/\{(\w+)\}/', $path, $matches);
            foreach ($methods as &$method) {
                foreach ($matches[1] as $parameter) {
                    $method['parameters'][] = [
                        'name' => $parameter, 'in' => 'path', 'required' => true,
                        'schema' => $parameter === 'userToken' ? $text + ['pattern' => '^[a-f0-9]{64}$'] : $int,
                    ];
                }
            }
            unset($method);
        }
        unset($methods);

        foreach ($paths as $path => &$methods) {
            foreach ($methods as $method => &$operation) {
                if (!in_array($method, ['get', 'post', 'put', 'patch', 'delete'], true)) {
                    continue;
                }
                $resourcePath = preg_match('#^/(users|teams|squads|announcements|events|catalog)(?:/|$)#', $path) === 1;
                $operation['tags'] = [$resourcePath ? match ($method) {
                    'get' => str_contains($path, '{id}') ? 'Read' : 'List',
                    'post' => 'Create', 'put', 'patch' => 'Update', 'delete' => 'Delete',
                } : 'Other'];
            }
            unset($operation);
        }
        unset($methods);

        return new JsonResponse([
            'openapi' => '3.1.0',
            'info' => ['title' => 'evolWars API', 'version' => '3.0.0', 'description' => 'Dates use ISO 8601 with an explicit time zone and up to six fractional second digits. Ranges include their start and exclude their end.'],
            'servers' => [['url' => '/api']],
            'security' => [['bearer' => []]],
            'paths' => $paths,
            'tags' => array_map(static fn (string $name): array => ['name' => $name], ['List', 'Read', 'Create', 'Update', 'Delete', 'Other']),
            'components' => ['securitySchemes' => ['bearer' => ['type' => 'http', 'scheme' => 'bearer', 'bearerFormat' => 'JWT']]],
        ]);
    }

    private function pagination(): array
    {
        return ['page' => self::INT + ['minimum' => 1, 'default' => 1], 'limit' => self::INT + ['minimum' => 1, 'maximum' => 100, 'default' => 25]];
    }

    private function page(array $schema): array
    {
        return $this->object(['items' => $this->array($schema), 'page' => self::INT, 'limit' => self::INT, 'total' => self::INT]);
    }

    private function array(array $items): array
    {
        return ['type' => 'array', 'items' => $items];
    }

    private function object(array $properties, array $required = []): array
    {
        return ['type' => 'object', 'properties' => $properties] + ($required ? ['required' => $required] : []);
    }

    private function enum(array $values): array
    {
        return self::TEXT + ['enum' => $values];
    }

    private function op(string $summary, ?array $output = null, ?array $input = null, int $code = 200, array $query = [], bool $public = false, string $mime = self::JSON): array
    {
        $operation = [
            'summary' => $summary,
            'parameters' => [],
            'responses' => [
                $code => ['description' => 'Operation completed successfully'] + ($output ? ['content' => [$mime => ['schema' => $output]]] : []),
                400 => ['description' => 'Invalid query parameters or request body'],
                401 => ['description' => 'Authentication required'], 403 => ['description' => 'Insufficient permissions'],
                404 => ['description' => 'Resource not found'], 409 => ['description' => 'Resource state conflict'],
            ],
        ];
        if ($public) {
            $operation['security'] = [];
        }
        if ($input) {
            $operation['requestBody'] = ['required' => true, 'content' => [self::JSON => ['schema' => $input]]];
        }
        foreach ($query as $name => $schema) {
            $operation['parameters'][] = ['name' => $name, 'in' => 'query', 'schema' => $schema];
        }

        return $operation;
    }
}
