<?php

declare(strict_types=1);

use App\Entity\User;
use App\Security\GoogleIdentity;
use Doctrine\ORM\EntityManagerInterface;
use Firebase\JWT\JWT;
use Google\AccessToken\Verify;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient(['environment' => 'test']);
        $database = self::getContainer()->get(EntityManagerInterface::class)->getConnection()->getDatabase();
        self::assertStringEndsWith('_test', $database, 'Las pruebas requieren una base PostgreSQL cuyo nombre termina en _test.');
    }

    public function testJwtRotatesRefreshTokensAndRejectsBadCredentials(): void
    {
        $this->call('GET', '/api/auth/me', 401);
        $this->call('POST', '/api/auth/login', 401, ['username' => 'test_superadmin', 'password' => 'incorrecta']);
        $ordinary = $this->login('squad_member');
        self::assertArrayNotHasKey('refreshToken', $ordinary);
        $tokens = $this->login('squad_member', true);
        $profile = $this->call('GET', '/api/auth/me', 200, token: $tokens['accessToken']);
        self::assertSame('member', $profile['memberships'][0]['role']);
        $new = $this->call('POST', '/api/auth/refresh', 200, ['refreshToken' => $tokens['refreshToken']]);
        self::assertNotSame(hash('sha256', $tokens['refreshToken']), hash('sha256', $new['refreshToken']));
        $this->call('POST', '/api/auth/refresh', 401, ['refreshToken' => $tokens['refreshToken']]);
        $this->call('POST', '/api/auth/logout', 204, ['refreshToken' => $new['refreshToken']]);
        $this->call('POST', '/api/auth/refresh', 401, ['refreshToken' => $new['refreshToken']]);
    }

    public function testGoogleOidcVerifiesSignatureIssuerAudienceAndLinkedSubject(): void
    {
        $this->client->disableReboot();
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        $rsa = openssl_pkey_get_details($key)['rsa'];
        $base64 = static fn (string $bytes): string => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
        $keys = ['keys' => [['kid' => 'prueba', 'kty' => 'RSA', 'alg' => 'RS256', 'n' => $base64($rsa['n']), 'e' => $base64($rsa['e'])]]];
        $handler = HandlerStack::create(new MockHandler(array_map(
            static fn () => new Response(200, ['Content-Type' => 'application/json'], json_encode($keys)),
            range(1, 6),
        )));
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $user = $em->getRepository(User::class)->findOneBy(['username' => 'test_outsider']);
        $user->googleSubject = 'subject-local';
        $em->flush();
        self::getContainer()->set(GoogleIdentity::class, new GoogleIdentity('cliente-local', new Verify(new Client(['handler' => $handler]))));
        $claims = ['iss' => 'https://accounts.google.com', 'aud' => 'cliente-local', 'sub' => 'subject-local', 'iat' => time(), 'exp' => time() + 180];
        $sign = static fn (array $changes = []) => JWT::encode($changes + $claims, $key, 'RS256', 'prueba');

        $tokens = $this->call('POST', '/api/auth/google', 200, ['idToken' => $sign()]);
        $this->call('GET', '/api/auth/me', 200, token: $tokens['accessToken']);
        foreach ([
            $sign(['aud' => 'otro']), $sign(['iss' => 'https://example.invalid']), $sign(['sub' => 'sin-vincular']),
            $sign(['exp' => time() - 20]),
            JWT::encode($claims, openssl_pkey_new(['private_key_bits' => 2048]), 'RS256', 'prueba'),
        ] as $invalid) {
            $this->call('POST', '/api/auth/google', 401, ['idToken' => $invalid]);
        }
    }

    public function testCrudAndInheritedPermissionsForEveryRole(): void
    {
        $tokens = [];
        foreach (['superadmin', 'squad_member', 'squad_war_arranger', 'squad_admin', 'squad_owner', 'team_member', 'team_admin', 'team_owner', 'global_admin', 'outsider'] as $name) {
            $tokens[$name] = $this->login($name)['accessToken'];
        }
        $root = $tokens['superadmin'];
        [$team, $squad] = $this->fixtureGroups($root);
        $event = $this->call('POST', '/api/events', 201, $this->event($squad), $root);
        $path = '/api/events/'.$event['id'];
        $this->call('POST', "$path/publish", 200, [], $root);
        foreach ([
            'superadmin' => [200, 200, 200], 'global_admin' => [200, 200, 200],
            'squad_member' => [200, 403, 403], 'squad_war_arranger' => [200, 200, 403],
            'squad_admin' => [200, 200, 200], 'squad_owner' => [200, 200, 200],
            'team_member' => [403, 403, 403], 'team_admin' => [200, 200, 200],
            'team_owner' => [200, 200, 200], 'outsider' => [403, 403, 403],
        ] as $name => [$view, $organize, $manage]) {
            $token = $tokens[$name];
            $this->call('GET', $path, $view, token: $token);
            $this->call('PATCH', $path, $organize, ['title' => 'Actualización de prueba'], $token);
            $this->call('GET', "/api/squads/$squad/memberships?state=invited", $manage, token: $token);
        }

        $this->call('PUT', "$path/attendance", 200, ['status' => 'tentative'], $tokens['squad_member']);
        $this->call('PUT', "$path/attendance", 403, ['status' => 'confirmed'], $tokens['team_member']);
        $outsider = $this->call('GET', '/api/auth/me', 200, token: $tokens['outsider'])['id'];
        $this->call('PUT', "/api/teams/$team/memberships/$outsider", 400, ['role' => 'war-arranger'], $root);
        $this->call('PUT', "/api/squads/$squad/memberships/$outsider", 200, ['role' => 'member', 'invite' => true], $root);
        $this->call('GET', $path, 403, token: $tokens['outsider']);
        $this->call('POST', "/api/squads/$squad/invitation", 200, ['decision' => 'accepted'], $tokens['outsider']);
        $this->call('GET', $path, 200, token: $tokens['outsider']);
        $this->call('DELETE', "/api/squads/$squad/memberships/$outsider", 204, token: $tokens['outsider']);

        $key = bin2hex(random_bytes(5));
        $team2 = $this->call('POST', '/api/teams', 201, ['name' => $key], $root)['id'];
        self::assertSame(1, $this->call('GET', "/api/teams?name=$key&sort=name&limit=1", 200, token: $root)['total']);
        $this->call('PATCH', "/api/teams/$team2", 200, ['name' => $key.'-editado'], $root);
        $squad2 = $this->call('POST', '/api/squads', 201, ['name' => $key, 'teamId' => $team2], $root)['id'];
        $this->call('PATCH', "/api/squads/$squad2", 200, ['name' => $key.'-escuadra'], $root);
        self::assertSame(1, $this->call('GET', "/api/squads?teamId=$team2", 200, token: $root)['total']);
        foreach (['squad_member', 'squad_war_arranger', 'squad_admin', 'squad_owner', 'team_member', 'team_admin', 'team_owner'] as $name) {
            $this->call('GET', "/api/squads/$squad2", 403, token: $tokens[$name]);
        }
        $this->call('DELETE', "/api/squads/$squad2", 204, token: $root);
        $this->call('DELETE', "/api/teams/$team2", 204, token: $root);
        $this->call('GET', "/api/teams/$team2", 404, token: $root);
        $user = $this->call('POST', '/api/users', 201, [
            'username' => $key, 'email' => $key.'@example.invalid', 'password' => bin2hex(random_bytes(12)),
        ], $root);
        self::assertArrayNotHasKey('password', $user);
        $userPath = '/api/users/'.$user['id'];
        $this->call('PATCH', $userPath, 200, ['displayName' => 'Persona nueva'], $root);
        self::assertSame(1, $this->call('GET', "/api/users?username=$key", 200, token: $root)['total']);
        $this->call('DELETE', $userPath, 204, token: $root);
        self::assertFalse($this->call('GET', $userPath, 200, token: $root)['active']);
        $this->call('GET', $userPath, 404, token: $tokens['squad_member']);

        $this->call('DELETE', $path, 204, token: $tokens['squad_war_arranger']);
        self::assertSame('cancelled', $this->call('GET', $path, 200, token: $root)['status']);
    }

    public function testRecurrenceCalendarStatisticsAndReadAudit(): void
    {
        $root = $this->login('superadmin')['accessToken'];
        $member = $this->login('squad_member')['accessToken'];
        [$team, $squad] = $this->fixtureGroups($root);
        $userId = $this->call('GET', '/api/auth/me', 200, token: $member)['id'];
        $event = $this->call('POST', '/api/events', 201, [
            'recurrence' => ['frequency' => 'weekly', 'weekdays' => [1, 3], 'count' => 3, 'timeZone' => 'Europe/Madrid'],
            'startsAt' => '2027-03-22T21:30:00+01:00', 'endsAt' => '2027-03-22T22:30:00+01:00',
            'type' => 'training', 'title' => str_repeat('Entreno, escuadrón; ', 6),
        ] + $this->event($squad), $root);
        $ids = $event['occurrenceIds'];
        self::assertCount(3, $ids);
        $third = $this->call('GET', '/api/events/'.$ids[2], 200, token: $root);
        self::assertSame('2027-03-29T19:30:00+00:00', $third['startsAt']);
        $this->call('POST', '/api/events/'.$ids[0].'/publish', 200, ['series' => true, 'lineup' => [$userId]], $root);
        $query = http_build_query(['seriesId' => $event['seriesId'], 'type' => 'training', 'start' => '2027-03-24T00:00:00Z', 'limit' => 1]);
        self::assertSame(2, $this->call('GET', '/api/events?'.$query, 200, token: $member)['total']);
        $this->call('GET', '/api/events?start=2027-03-24T00:00:00', 400, token: $member);
        $ics = $this->call('GET', '/api/events/'.$ids[2].'/ics', 200, token: $member, json: false);
        self::assertStringContainsString('DTSTART:20270329T193000Z', $ics);
        self::assertStringContainsString('Entreno\, escuadrón\;', $ics);
        foreach (explode("\r\n", $ics) as $line) {
            self::assertLessThanOrEqual(75, strlen($line));
            self::assertTrue(mb_check_encoding($line, 'UTF-8'));
        }
        $url = $this->call('POST', '/api/calendar/token', 201, token: $member)['url'];
        self::assertStringContainsString('BEGIN:VCALENDAR', $this->call('GET', $url, 200, json: false));
        $this->call('DELETE', '/api/calendar/token', 204, token: $member);
        $this->call('GET', $url, 404);

        $war = $this->call('POST', '/api/events', 201, [
            'startsAt' => '2021-11-15T20:30:00.125Z', 'endsAt' => '2021-11-15T21:30:00Z',
        ] + $this->event($squad), $root);
        $path = '/api/events/'.$war['id'];
        self::assertSame('2021-11-15T20:30:00.125000+00:00', $this->call('GET', $path, 200, token: $root)['startsAt']);
        $this->call('POST', "$path/publish", 200, ['lineup' => [$userId]], $root);
        $this->call('PUT', "$path/result", 403, ['roundsWon' => 3, 'roundsLost' => 1], $member);
        $this->call('PUT', "$path/result", 200, [
            'roundsWon' => 3, 'roundsLost' => 1, 'players' => [['userId' => $userId, 'frags' => 18, 'deaths' => 9]],
        ], $root);
        $query = '?start=2021-11-15T20%3A30%3A00Z&end=2021-11-16T00%3A00%3A00Z';
        foreach (["users/$userId", "squads/$squad", "teams/$team"] as $scope) {
            $stats = $this->call('GET', '/api/stats/'.$scope.$query, 200, token: $root);
            self::assertGreaterThanOrEqual(1, $stats['wins']);
            self::assertGreaterThanOrEqual(18, $stats['frags']);
        }

        $notice = $this->call('POST', '/api/announcements', 201, ['title' => 'Aviso', 'body' => 'Información'], $root);
        $path = '/api/announcements/'.$notice['id'];
        $this->call('PUT', "$path/read", 200, token: $member);
        $this->call('PUT', "$path/read", 200, token: $member);
        $this->call('PUT', "$path/dismiss", 200, token: $member);
        $this->call('GET', "$path/read-history", 403, token: $member);
        $this->call('DELETE', "$path/reads/$userId", 204, token: $root);
        $history = $this->call('GET', "$path/read-history?order=asc&userId=$userId", 200, token: $root);
        self::assertSame(['seen', 'reset'], array_column($history['items'], 'action'));
        self::assertSame([$userId, $userId], array_column($history['items'], 'userId'));
        $this->call('DELETE', $path, 204, token: $root);

        $doc = $this->call('GET', '/api/doc.json', 200);
        self::assertSame('3.1.0', $doc['openapi']);
        self::assertArrayHasKey('/calendar/feed/{userToken}.ics', $doc['paths']);
    }

    private function event(int $squad): array
    {
        return [
            'title' => 'War de prueba', 'squadId' => $squad, 'type' => 'war',
            'startsAt' => (new DateTimeImmutable('+3 days'))->format(DATE_ATOM),
            'endsAt' => (new DateTimeImmutable('+3 days +1 hour'))->format(DATE_ATOM),
        ];
    }

    private function fixtureGroups(string $token): array
    {
        $team = $this->call('GET', '/api/teams?'.http_build_query(['name' => 'Equipo de pruebas']), 200, token: $token);
        $squad = $this->call('GET', '/api/squads?'.http_build_query(['name' => 'Escuadra de pruebas']), 200, token: $token);

        return [$team['items'][0]['id'], $squad['items'][0]['id']];
    }

    private function login(string $name, bool $remember = false): array
    {
        $username = 'test_'.$name;
        return $this->call('POST', '/api/auth/login', 200, ['username' => $username, 'password' => $username, 'remember' => $remember]);
    }

    private function call(string $method, string $url, int $status, ?array $body = null, ?string $token = null, bool $json = true): array|string
    {
        $server = ['CONTENT_TYPE' => 'application/json'];
        if ($token) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }
        $this->client->request($method, $url, [], [], $server, $body === null ? null : json_encode((object) $body, JSON_THROW_ON_ERROR));
        $response = $this->client->getResponse();
        self::assertSame($status, $response->getStatusCode(), $method.' '.preg_replace('~/feed/[^/]+~', '/feed/[oculto]', $url));
        if ($status === 204) {
            return [];
        }

        return $json ? json_decode($response->getContent(), true, 32, JSON_THROW_ON_ERROR) : $response->getContent();
    }
}
