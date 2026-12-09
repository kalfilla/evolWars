<?php

namespace App\Controller;

use App\Domain\{Dates, Resources};
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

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
            'frequency' => $this->enum(['weekly', 'biweekly', 'monthly']),
            'weekdays' => $this->array($int + ['minimum' => 1, 'maximum' => 7]),
            'count' => $int + ['minimum' => 1, 'maximum' => 260], 'until' => $date,
            'timeZone' => $text + ['example' => 'Europe/Madrid'],
        ], ['frequency']) + ['oneOf' => [['required' => ['count']], ['required' => ['until']]]];
        $nullableDate = ['anyOf' => [$date, ['type' => 'null']]];
        $nullableInt = ['type' => ['integer', 'null']];
        $user = $this->object([
            'id' => $int, 'username' => $text, 'displayName' => $text, 'email' => $text,
            'globalRole' => $this->enum(['member', 'admin', 'superadmin']), 'active' => $bool,
        ], ['id', 'username', 'displayName', 'globalRole']);
        $membership = $this->object([
            'id' => $int, 'userId' => $int, 'teamId' => $nullableInt, 'squadId' => $nullableInt,
            'role' => $role, 'state' => $this->enum(['invited', 'active']), 'username' => $text,
        ]);
        $notice = ['title' => $text, 'body' => $text, 'priority' => $int + ['minimum' => 0, 'maximum' => 2], 'expiresAt' => $nullableDate];
        $event = [
            'squadId' => $int, 'title' => $text, 'type' => $type, 'startsAt' => $date, 'endsAt' => $date,
            'description' => $text, 'comments' => $text, 'opponent' => $text, 'difficulty' => $text, 'server' => $text, 'map' => $text,
        ];
        $profile = $user;
        $profile['properties']['role'] = $user['properties']['globalRole'];
        $profile['properties']['memberships'] = $this->array($membership);
        $tokens = $this->object([
            'accessToken' => $text, 'refreshToken' => $text, 'tokenType' => $text, 'expiresIn' => $int, 'user' => $profile,
        ], ['accessToken', 'tokenType', 'expiresIn', 'user']);
        $paths = [];
        $shapes = [
            'users' => [$user, array_diff_key($user['properties'], ['id' => true]) + [
                'password' => $text + ['writeOnly' => true], 'googleSubject' => ['type' => ['string', 'null']],
            ], ['username', 'email']],
            'teams' => [$this->object(['id' => $int, 'name' => $text]), ['name' => $text], ['name']],
            'squads' => [$this->object(['id' => $int, 'name' => $text, 'teamId' => $int]), ['name' => $text, 'teamId' => $int], ['name', 'teamId']],
            'announcements' => [$this->object($notice + [
                'id' => $int, 'authorId' => $nullableInt, 'createdAt' => $date, 'seenAt' => $nullableDate, 'readAt' => $nullableDate,
                'hiddenAt' => $nullableDate, 'active' => $bool,
            ]), $notice, ['title', 'body']],
            'events' => [$this->object($event + [
                'id' => $int, 'teamId' => $int, 'authorId' => $nullableInt, 'seriesId' => ['type' => ['string', 'null']],
                'status' => $status, 'updatedAt' => $date, 'attendance' => ['anyOf' => [$attendance, ['type' => 'null']]],
                'roundsWon' => $nullableInt, 'roundsLost' => $nullableInt, 'selected' => $bool,
                'lineup' => $this->array($this->object(['userId' => $int, 'displayName' => $text])), 'occurrenceIds' => $this->array($int),
                'start' => $date, 'end' => $date, 'category' => $text, 'comments' => $text, 'canRespond' => $bool,
                'teamName' => $text, 'squadName' => $text, 'result' => ['type' => ['object', 'null']],
            ]), $event, ['squadId', 'title', 'type', 'startsAt', 'endsAt']],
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
                'get' => $this->op('Listar '.$name, $this->page($output), query: $this->pagination() + $filter),
                'post' => $this->op('Crear '.$name, $output, $this->object($input + ($name === 'events' ? ['recurrence' => $recurrence] : []), $required), 201),
            ];
            $paths["/$name/{id}"] = [
                'get' => $this->op('Consultar '.$name, $output),
                'patch' => $this->op('Editar '.$name, $output, $this->object($input)),
                'put' => $this->op('Actualizar '.$name, $output, $this->object($input)),
                'delete' => $this->op('Dar de baja '.$name, code: 204),
            ];
        }
        foreach (['teams', 'squads'] as $scope) {
            $paths["/$scope/{id}/memberships"]['get'] = $this->op('Listar pertenencias', $this->page($membership), query: $this->pagination() + [
                'role' => $role, 'state' => $membership['properties']['state'], 'order' => $this->enum(['asc', 'desc']),
            ]);
            $paths["/$scope/{id}/memberships/{userId}"] = [
                'put' => $this->op('Asignar rol o invitar', $membership, $this->object(['role' => $role, 'invite' => $bool], ['role'])),
                'delete' => $this->op('Dar de baja una pertenencia', code: 204),
            ];
            $invitation = $this->op('Aceptar o rechazar invitación', $membership, $this->object([
                'decision' => $this->enum(['accepted', 'declined']),
            ], ['decision']));
            $invitation['responses']['204'] = ['description' => 'Invitación rechazada'];
            $paths["/$scope/{id}/invitation"]['post'] = $invitation;
        }

        $paths['/invitations']['get'] = $this->op('Listar mis invitaciones', $this->page($membership), query: $this->pagination());
        $paths['/auth/login']['post'] = $this->op('Iniciar sesión', $tokens, $this->object([
            'username' => $text, 'password' => $text + ['writeOnly' => true], 'remember' => $bool,
        ], ['username', 'password']), public: true);
        $paths['/auth/google']['post'] = $this->op('Validar identidad OIDC de Google vinculada a la cuenta', $tokens, $this->object([
            'idToken' => $text + ['writeOnly' => true], 'remember' => $bool,
        ], ['idToken']), public: true);
        $paths['/auth/refresh']['post'] = $this->op('Rotar token de renovación', $tokens, $this->object([
            'refreshToken' => $text + ['writeOnly' => true],
        ], ['refreshToken']), public: true);
        $paths['/auth/logout']['post'] = $this->op('Revocar token de renovación', input: $this->object(['refreshToken' => $text]), code: 204, public: true);
        $paths['/auth/me']['get'] = $this->op('Consultar mi cuenta y sus pertenencias', $profile);
        $paths['/announcements/{id}/read']['put'] = $this->op('Marcar mi lectura', $this->object(['seenAt' => $date, 'readAt' => $date]));
        $paths['/announcements/{id}/dismiss']['put'] = $this->op('Ocultar un aviso leído', $this->object(['hiddenAt' => $date]));
        $paths['/announcements/{id}/reads']['get'] = $this->op('Listar lecturas vigentes', $this->page($this->object([
            'username' => $text, 'userId' => $int, 'seenAt' => $date, 'readAt' => $date, 'hiddenAt' => $nullableDate,
        ])), query: $this->pagination());
        $paths['/announcements/{id}/reads/{userId}']['delete'] = $this->op('Restablecer lectura individual', code: 204);
        $paths['/announcements/{id}/read-history']['get'] = $this->op('Consultar historial de lecturas', $this->page($this->object([
            'userId' => $nullableInt, 'actorId' => $nullableInt, 'username' => $text, 'actor' => $text, 'action' => $this->enum(['seen', 'reset']), 'occurredAt' => $date,
        ])), query: $this->pagination() + $dates + ['userId' => $int, 'username' => $text, 'action' => $text, 'order' => $text]);
        $paths['/events/{id}/attendance'] = [
            'get' => $this->op('Listar respuestas y convocatoria', $this->page($this->object([
                'userId' => $int, 'status' => ['anyOf' => [$attendance, ['type' => 'null']]], 'selected' => $bool, 'updatedAt' => $date,
            ])), query: $this->pagination() + ['status' => $attendance]),
            'put' => $this->op('Responder a un evento', $this->object(['status' => $attendance, 'updatedAt' => $date]), $this->object(['status' => $attendance], ['status'])),
        ];
        $paths['/events/{id}/publish']['post'] = $this->op('Publicar convocatoria', $shapes['events'][0], $this->object([
            'lineup' => $this->array($int), 'series' => $bool,
        ]));
        $player = $this->object([
            'userId' => $int, 'frags' => $int, 'deaths' => $int, 'firstFrags' => $nullableInt,
            'firstDeaths' => $nullableInt, 'secondFrags' => $nullableInt, 'secondDeaths' => $nullableInt,
        ], ['userId', 'frags', 'deaths']);
        $result = $this->object(['roundsWon' => $int, 'roundsLost' => $int, 'players' => $this->array($player)], ['roundsWon', 'roundsLost']);
        $paths['/events/{id}/result'] = [
            'get' => $this->op('Consultar resultado', $result),
            'put' => $this->op('Registrar o reemplazar resultado', $result, $result),
        ];
        $paths['/calendar/token'] = [
            'post' => $this->op('Generar o rotar URL de suscripción', $this->object(['url' => $text]), code: 201),
            'delete' => $this->op('Revocar URL de suscripción', code: 204),
        ];
        $paths['/calendar/feed/{userToken}.ics']['get'] = $this->op('Suscribirse al calendario personal', $text, public: true, mime: 'text/calendar');
        $paths['/events/{id}/ics']['get'] = $this->op('Descargar un evento en iCalendar', $text, mime: 'text/calendar');
        foreach (['users', 'squads', 'teams'] as $scope) {
            $counts = array_fill_keys(['played', 'wins', 'losses', 'draws', 'eligibleEvents', 'responses', 'confirmed', 'declined', 'appearances', 'calledSlots', 'playedSlots', 'frags', 'deaths', 'fragDifference'], $int);
            $ratios = array_fill_keys(['confirmationRatio', 'participationRatio', 'winRatio', 'fragDeathRatio'], ['type' => ['number', 'null']]);
            $paths["/stats/$scope/{id}"]['get'] = $this->op('Consultar estadísticas agregadas', $this->object($counts + $ratios + [
                'scope' => $text, 'id' => $int,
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

        return new JsonResponse([
            'openapi' => '3.1.0',
            'info' => ['title' => 'evolWars API', 'version' => '3.0.0', 'description' => 'Fechas ISO 8601 con zona horaria y hasta seis decimales en los segundos. Los rangos incluyen el inicio y excluyen el extremo final.'],
            'servers' => [['url' => '/api']],
            'security' => [['bearer' => []]],
            'paths' => $paths,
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
                $code => ['description' => 'Operación correcta'] + ($output ? ['content' => [$mime => ['schema' => $output]]] : []),
                400 => ['description' => 'Parámetros o cuerpo no válidos'],
                401 => ['description' => 'No autenticado'], 403 => ['description' => 'Sin permiso'],
                404 => ['description' => 'Recurso no encontrado'], 409 => ['description' => 'Conflicto con el estado del recurso'],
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
