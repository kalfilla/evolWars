<?php

declare(strict_types=1);

use App\Feature\Auth\Entity\PasswordReset;
use App\Feature\Auth\Entity\RefreshToken;
use App\Feature\Users\Entity\User;
use App\Feature\Auth\Application\GoogleIdentity;
use Doctrine\ORM\EntityManagerInterface;
use Firebase\JWT\JWT;
use Google\AccessToken\Verify;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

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

    public function testPasswordResetIsGenericOneTimeAndInvalidatesRefreshSessions(): void
    {
        $unknown = $this->call('POST', '/api/auth/password-reset', 202, ['email' => 'missing@example.invalid']);
        self::assertStringContainsString('Si existe una cuenta', $unknown['message']);

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $user = new User();
        $user->username = 'password_reset_test';
        $user->displayName = $user->username;
        $user->email = 'password_reset_test@example.invalid';
        $user->password = self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, 'password_reset_test');
        $em->persist($user);
        $em->flush();
        $plain = bin2hex(random_bytes(32));
        $reset = new PasswordReset();
        $reset->user = $user;
        $reset->tokenDigest = hash('sha256', $plain);
        $reset->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $reset->expiresAt = $reset->createdAt->modify('+30 minutes');
        $refreshPlain = bin2hex(random_bytes(32));
        $refresh = new RefreshToken();
        $refresh->user = $user;
        $refresh->digest = hash('sha256', $refreshPlain);
        $refresh->expiresAt = $reset->expiresAt;
        $em->persist($reset);
        $em->persist($refresh);
        $em->flush();

        $this->call('POST', '/api/auth/password-reset/confirm', 200, ['token' => $plain, 'password' => 'Nueva-clave-segura-123']);
        $this->call('POST', '/api/auth/password-reset/confirm', 401, ['token' => $plain, 'password' => 'Nueva-clave-segura-123']);
        $this->call('POST', '/api/auth/refresh', 401, ['refreshToken' => $refreshPlain]);
        self::assertArrayHasKey('accessToken', $this->call('POST', '/api/auth/login', 200, [
            'username' => 'password_reset_test', 'password' => 'Nueva-clave-segura-123',
        ]));
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->remove($em->getRepository(User::class)->findOneBy(['username' => 'password_reset_test']));
        $em->flush();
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
        $autoNotices = $this->call('GET', '/api/announcements?limit=100', 200, token: $root)['items'];
        $autoCount = count(array_filter($autoNotices, static fn (array $notice): bool => $notice['title'] === 'Nueva convocatoria: War de prueba'));
        self::assertGreaterThan(0, $autoCount);
        $this->call('POST', "$path/publish", 200, [], $root);
        $autoNotices = $this->call('GET', '/api/announcements?limit=100', 200, token: $root)['items'];
        self::assertSame($autoCount, count(array_filter($autoNotices, static fn (array $notice): bool => $notice['title'] === 'Nueva convocatoria: War de prueba')));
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

        $this->call('PUT', "$path/attendance", 400, ['status' => 'tentative'], $tokens['squad_member']);
        $this->call('PUT', "$path/attendance", 403, ['status' => 'confirmed'], $tokens['team_member']);
        $past = $this->call('POST', '/api/events', 201, [
            'startsAt' => '2021-12-01T10:00:00Z', 'endsAt' => '2021-12-01T11:00:00Z',
        ] + $this->event($squad), $root);
        $pastPath = '/api/events/'.$past['id'];
        $this->call('PATCH', $pastPath, 403, ['title' => 'Denied for scoped admin'], $tokens['squad_admin']);
        $this->call('PATCH', $pastPath, 403, ['title' => 'Denied for war arranger'], $tokens['squad_war_arranger']);
        $this->call('PATCH', $pastPath, 200, ['title' => 'Updated by inherited owner'], $tokens['team_owner']);
        $this->call('PATCH', $pastPath, 200, ['title' => 'Updated by global admin'], $tokens['global_admin']);
        $this->call('PATCH', $pastPath, 200, ['title' => 'Updated by superadmin'], $root);
        $outsider = $this->call('GET', '/api/auth/me', 200, token: $tokens['outsider'])['id'];
        $this->call('PUT', "/api/teams/$team/memberships/$outsider", 400, ['role' => 'war-arranger'], $root);
        $this->call('PUT', "/api/squads/$squad/memberships/$outsider", 200, ['role' => 'member', 'invite' => true], $root);
        $this->call('GET', $path, 403, token: $tokens['outsider']);
        $this->call('POST', "/api/squads/$squad/invitation", 200, ['decision' => 'accepted'], $tokens['outsider']);
        $this->call('GET', $path, 200, token: $tokens['outsider']);
        $this->call('DELETE', "/api/squads/$squad/memberships/$outsider", 204, token: $tokens['outsider']);

        $key = bin2hex(random_bytes(5));
        $team2 = $this->call('POST', '/api/teams', 201, ['name' => $key], $root)['id'];
        $teamPage = $this->call('GET', "/api/teams?name=$key&sort=name&limit=10", 200, token: $root);
        self::assertSame(1, $teamPage['total']);
        self::assertSame(1, $teamPage['pages']);
        self::assertSame(10, $teamPage['limit']);
        $this->call('GET', "/api/teams?name=$key&limit=1", 400, token: $root);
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
        $query = http_build_query(['seriesId' => $event['seriesId'], 'type' => 'training', 'start' => '2027-03-24T00:00:00Z', 'limit' => 10]);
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
        self::assertSame(['seen', 'dismissed', 'reset'], array_column($history['items'], 'action'));
        self::assertSame([$userId, $userId, $userId], array_column($history['items'], 'userId'));
        self::assertSame(3, $this->call('GET', "$path/read-history?username=TEST_SQUAD_MEMBER", 200, token: $root)['total']);
        $this->call('DELETE', $path, 204, token: $root);

        $doc = $this->call('GET', '/api/doc.json', 200);
        self::assertSame('3.1.0', $doc['openapi']);
        self::assertArrayHasKey('/calendar/feed/{userToken}.ics', $doc['paths']);
    }

    public function testTeamAndSquadConversionPreservesTheEventAndItsPermissions(): void
    {
        $root = $this->login('superadmin')['accessToken'];
        $owner = $this->login('team_owner')['accessToken'];
        $organizer = $this->login('squad_war_arranger')['accessToken'];
        $member = $this->login('squad_member')['accessToken'];
        $outsider = $this->login('outsider')['accessToken'];
        $name = 'Conversión '.bin2hex(random_bytes(5));
        $team = $this->call('POST', '/api/teams', 201, ['name' => $name], $root)['id'];
        $teamPath = "/api/teams/$team";
        foreach (['owner' => $owner, 'member' => $member] as $role => $token) {
            $id = $this->call('GET', '/api/auth/me', 200, token: $token)['id'];
            $this->call('PUT', "$teamPath/memberships/$id", 200, ['role' => $role], $root);
        }
        $organizerId = $this->call('GET', '/api/auth/me', 200, token: $organizer)['id'];
        $this->call('PUT', "$teamPath/memberships/$organizerId", 400, ['role' => 'war-arranger'], $root);
        $memberId = $this->call('GET', '/api/auth/me', 200, token: $member)['id'];
        $payload = $this->event(0);
        unset($payload['squadId']);
        $payload['teamId'] = $team;
        $event = $this->call('POST', '/api/events', 201, $payload, $owner);
        $path = '/api/events/'.$event['id'];
        self::assertNull($event['squadId']);
        $this->call('GET', $path, 403, token: $member);
        $this->call('POST', "$path/publish", 200, ['lineup' => [$memberId]], $owner);
        $this->call('PUT', "$path/attendance", 200, ['status' => 'confirmed'], $member);
        self::assertSame(1, $this->call('GET', "/api/events?teamId=$team", 200, token: $member)['total']);
        $this->call('POST', '/api/squads', 409, ['name' => $name, 'teamId' => $team], $owner);
        $this->call('POST', "$teamPath/convert-to-squad", 403, [], $outsider);
        $this->call('POST', "$teamPath/convert-to-squad", 409, ['squadId' => 1], $owner);

        $squad = $this->call('POST', "$teamPath/convert-to-squad", 201, [], $owner)['id'];
        $event = $this->call('GET', $path, 200, token: $member);
        self::assertSame($squad, $event['squadId']);
        self::assertSame('confirmed', $event['attendance']);
        self::assertTrue($event['selected']);
        self::assertSame($team, $this->call('GET', "$teamPath", 200, token: $member)['id']);
        $this->call('POST', '/api/events', 409, $payload, $owner);

        $this->call('PATCH', $path, 200, ['startsAt' => '2021-12-01T10:00:00Z', 'endsAt' => '2021-12-01T11:00:00Z'], $owner);
        $this->call('PUT', "$path/result", 200, [
            'roundsWon' => 2, 'roundsLost' => 1, 'players' => [['userId' => $memberId, 'frags' => 7, 'deaths' => 4]],
        ], $owner);
        $this->call('PUT', "/api/squads/$squad/memberships/$organizerId", 200, ['role' => 'war-arranger'], $owner);
        $this->call('PATCH', $path, 403, ['description' => 'Scoped organizers cannot edit past events'], $organizer);
        $this->call('POST', "/api/squads/$squad/convert-to-team", 403, [], $organizer);
        $promoted = $this->call('POST', "/api/squads/$squad/convert-to-team", 201, [], $owner);
        self::assertSame($team, $promoted['id']);
        $event = $this->call('GET', $path, 200, token: $member);
        self::assertNull($event['squadId']);
        self::assertSame('confirmed', $event['attendance']);
        self::assertSame(7, $this->call('GET', "$path/result", 200, token: $member)['players'][0]['frags']);
        self::assertSame(1, $this->call('GET', "/api/stats/teams/$team", 200, token: $member)['wins']);
        $this->call('GET', $path, 403, token: $outsider);
        $this->call('PATCH', $path, 200, ['description' => 'Edited by the scope owner'], $owner);
        $this->call('PATCH', $path, 200, ['description' => 'Edited by a global administrator'], $root);

        $target = $this->call('POST', '/api/teams', 201, ['name' => "$name destino"], $root)['id'];
        $inherited = $this->login('team_admin')['accessToken'];
        $adminId = $this->call('GET', '/api/auth/me', 200, token: $inherited)['id'];
        $this->call('PUT', "/api/teams/$target/memberships/$adminId", 200, ['role' => 'admin'], $root);
        $squad = $this->call('POST', "$teamPath/convert-to-squad", 201, ['teamId' => $target], $root)['id'];
        $this->call('GET', $teamPath, 404, token: $root);
        $this->call('PATCH', $path, 403, ['description' => 'Scoped team admins cannot edit past events'], $inherited);
        $this->call('PATCH', $path, 200, ['description' => 'Past event updated globally'], $root);
        $promoted = $this->call('POST', "/api/squads/$squad/convert-to-team", 201, ['name' => "$name independiente"], $root)['id'];
        $this->call('PATCH', "/api/teams/$promoted", 200, ['name' => "$name final"], $inherited);
        self::assertSame($promoted, $this->call('GET', $path, 200, token: $member)['teamId']);
        self::assertSame(1, $this->call('GET', "/api/stats/teams/$promoted", 200, token: $inherited)['wins']);
    }

    public function testCatalogScopedNoticesSettingsAndOpenRecurrence(): void
    {
        $root = $this->login('superadmin')['accessToken'];
        $owner = $this->login('team_owner')['accessToken'];
        $member = $this->login('squad_member')['accessToken'];
        $outsider = $this->login('outsider')['accessToken'];
        $ownerId = $this->call('GET', '/api/auth/me', 200, token: $owner)['id'];
        $memberId = $this->call('GET', '/api/auth/me', 200, token: $member)['id'];
        $key = bin2hex(random_bytes(5));
        $catalog = $this->call('GET', '/api/catalog', 200, token: $owner);
        self::assertNotEmpty($this->call('GET', '/api/appearance/assets?kind=background', 200, token: $owner));
        self::assertStringContainsString('/assets/branding/', $this->call('GET', '/api/appearance/logo', 200)['url']);
        $game = array_values(array_filter($catalog, static fn ($row) => $row['kind'] === 'game' && $row['code'] === 'CS2'))[0];
        $wow = array_values(array_filter($catalog, static fn ($row) => $row['kind'] === 'game' && $row['code'] === 'WoW'))[0];
        $type = array_values(array_filter($catalog, static fn ($row) => $row['kind'] === 'event-type' && $row['parentId'] === $game['parentId']))[0];
        $map = array_values(array_filter($catalog, static fn ($row) => $row['kind'] === 'map' && $row['parentId'] === $game['id']))[0];
        $this->call('POST', '/api/catalog', 403, ['kind' => 'server', 'name' => $key], $owner);
        $server = $this->call('POST', '/api/catalog', 201, ['kind' => 'server', 'name' => $key], $root)['id'];
        $team = $this->call('POST', '/api/teams', 201, [
            'name' => 'Maestros '.$key, 'gameIds' => [$game['id']], 'serverIds' => [$server],
        ], $root)['id'];
        $this->call('PUT', "/api/teams/$team/memberships/$ownerId", 200, ['role' => 'owner'], $root);
        $this->call('PUT', "/api/teams/$team/memberships/$memberId", 200, ['role' => 'member'], $root);
        $this->call('DELETE', "/api/catalog/$server", 409, token: $root);

        $data = [
            'title' => 'Serie sin fecha final', 'teamId' => $team, 'gameId' => $game['id'], 'eventTypeId' => $type['id'],
            'mapId' => $map['id'], 'serverId' => $server, 'startsAt' => '2027-01-04T20:00:00+01:00',
            'endsAt' => '2027-01-04T22:00:00+01:00',
            'recurrence' => ['frequency' => 'weekly', 'interval' => 1, 'weekdays' => [1], 'timeZone' => 'Europe/Madrid'],
        ];
        $this->call('POST', '/api/events', 400, ['gameId' => $wow['id']] + $data, $owner);
        $event = $this->call('POST', '/api/events', 201, $data, $owner);
        self::assertSame($game['name'], $event['gameName']);
        self::assertSame($type['name'], $event['eventTypeName']);
        $this->call('POST', '/api/events/'.$event['id'].'/publish', 200, ['series' => true], $owner);
        $query = http_build_query(['seriesId' => $event['seriesId'], 'start' => '2034-01-01T00:00:00Z', 'end' => '2034-01-17T00:00:00Z']);
        $future = $this->call('GET', '/api/events?'.$query, 200, token: $member);
        self::assertCount(3, $future['items']);
        self::assertSame(array_column($future['items'], 'id'),
            array_column($this->call('GET', '/api/events?'.$query, 200, token: $member)['items'], 'id'));
        self::assertSame(0, $this->call('GET', '/api/events?'.$query, 200, token: $outsider)['total']);

        $notice = ['title' => 'Aviso del team', 'body' => 'Solo para miembros', 'teamId' => $team];
        $this->call('POST', '/api/announcements', 403, $notice, $member);
        $id = $this->call('POST', '/api/announcements', 201, $notice, $owner)['id'];
        $this->call('GET', "/api/announcements/$id", 200, token: $member);
        $this->call('GET', "/api/announcements/$id", 403, token: $outsider);
        self::assertNotContains($id, array_column($this->call('GET', '/api/announcements', 200, token: $outsider)['items'], 'id'));
        $catalog = $this->call('GET', '/api/catalog', 200, token: $root);
        $priority = array_values(array_filter($catalog, static fn (array $entry): bool => $entry['kind'] === 'priority'))[0];
        $richId = $this->call('POST', '/api/announcements', 201, [
            'title' => 'Aviso enriquecido', 'body' => '<p>Contenido seguro</p><script>window.bad = true</script>',
            'contentType' => 'rich', 'bodyFormat' => 'html', 'priorityId' => $priority['id'], 'teamId' => $team,
        ], $owner)['id'];
        $rich = $this->call('GET', "/api/announcements/$richId", 200, token: $owner);
        self::assertStringContainsString('Contenido seguro', $rich['body']);
        self::assertStringNotContainsString('<script', $rich['body']);
        $this->call('PUT', "/api/announcements/$richId/read", 200, token: $member);
        self::assertSame(1, $this->call('PUT', "/api/announcements/$richId/reads/reset", 200, token: $owner)['reset']);
        $this->call('DELETE', "/api/announcements/$richId", 204, token: $owner);
        $this->call('DELETE', "/api/announcements/$id", 204, token: $owner);

        $this->call('PATCH', "/api/users/$ownerId", 200, ['settings' => ['theme' => 'light']], $owner);
        $this->call('PATCH', "/api/users/$ownerId", 200, ['settings' => ['density' => 'compact']], $owner);
        self::assertSame(['theme' => 'light', 'density' => 'compact'], $this->login('team_owner')['user']['settings']);
        $search = $this->call('GET', '/api/users?search=TEST_SQUAD_MEMBER', 200, token: $owner);
        self::assertContains($memberId, array_column($search['items'], 'id'));
        $sensitiveSearch = $this->call('GET', '/api/users?search=TEST_SQUAD_MEMBER&ciai=false', 200, token: $owner);
        self::assertNotContains($memberId, array_column($sensitiveSearch['items'], 'id'));
    }

    public function testProfileProtectsPersonalDataPasswordAndLevel(): void
    {
        $root = $this->login('superadmin')['accessToken'];
        $admin = $this->login('global_admin')['accessToken'];
        $other = $this->login('outsider')['accessToken'];
        $username = 'perfil_'.bin2hex(random_bytes(5));
        $password = bin2hex(random_bytes(12));
        $nextPassword = bin2hex(random_bytes(12));
        $stored = $this->call('POST', '/api/users', 201, ['username' => $username,
            'email' => "$username@example.test", 'password' => $password], $root);
        $session = $this->call('POST', '/api/auth/login', 200, ['username' => $username, 'password' => $password, 'remember' => true]);
        $token = $session['accessToken'];
        $path = '/api/users/'.$stored['id'];

        $payload = ['displayName' => 'Nickname', 'firstName' => 'María', 'lastName' => 'López',
            'birthDate' => '1996-02-29', 'address' => 'Camino de prueba', 'province' => 'Madrid',
            'phone' => '+34 600 000 000', 'website' => 'https://example.test', 'steamId' => 'STEAM_0:1:42',
            'description' => 'Perfil de prueba'];
        $profile = $this->call('PATCH', $path, 200, $payload, $token);
        foreach ($payload as $key => $value) {
            self::assertSame($value, $profile[$key]);
        }
        $this->call('PATCH', $path, 400, ['birthDate' => '1996-02-30'], $token);
        $this->call('PATCH', $path, 403, ['globalRole' => 'admin'], $token);
        $this->call('PATCH', $path, 403, ['globalRole' => 'superadmin'], $admin);
        self::assertArrayNotHasKey('birthDate', $this->call('GET', $path, 200, token: $other));
        $this->call('PATCH', $path, 400, ['password' => $nextPassword, 'currentPassword' => 'incorrecta'], $token);
        $this->call('PATCH', $path, 200, ['password' => $nextPassword, 'currentPassword' => $password], $token);
        $this->call('POST', '/api/auth/login', 401, ['username' => $username, 'password' => $password]);
        $this->call('POST', '/api/auth/refresh', 401, ['refreshToken' => $session['refreshToken']]);
        $newSession = $this->call('POST', '/api/auth/login', 200, ['username' => $username, 'password' => $nextPassword]);
        self::assertSame('1996-02-29', $newSession['user']['birthDate']);
        $this->call('PATCH', $path, 403, ['globalRole' => 'admin'], $admin);
        $this->call('PATCH', $path, 200, ['globalRole' => 'admin'], $root);
    }

    public function testChangelogReturnsPublicVersionAndMarkdown(): void
    {
        $entry = $this->call('GET', '/api/changelog', 200);
        self::assertSame('3.0.0', $entry['version']);
        self::assertStringContainsString('## [3.0.0]', $entry['markdown']);
        self::assertStringContainsString('## Historial de v1 y v2', $entry['markdown']);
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

    public function testMatchDeltasAnalyticsBatchAndPersonalDismissal(): void
    {
        $root = $this->login('superadmin')['accessToken'];
        $owner = $this->login('team_owner')['accessToken'];
        $member = $this->login('squad_member')['accessToken'];
        $outsider = $this->login('outsider')['accessToken'];
        $memberId = $this->call('GET', '/api/auth/me', 200, token: $member)['id'];
        $ownerId = $this->call('GET', '/api/auth/me', 200, token: $owner)['id'];
        $key = bin2hex(random_bytes(5));
        $catalog = $this->call('GET', '/api/catalog', 200, token: $root);
        $game = array_values(array_filter($catalog, static fn ($row) => $row['code'] === 'CS:Source'))[0];
        $practice = array_values(array_filter($catalog, static fn ($row) => $row['kind'] === 'event-type'
            && $row['code'] === 'training' && $row['parentId'] === $game['parentId']))[0];
        $base = '/api/teams/'.$this->call('POST', '/api/teams', 201, ['name' => $key, 'gameIds' => [$game['id']]], $root)['id'];
        $this->call('PUT', "$base/memberships/$ownerId", 200, ['role' => 'owner'], $root);
        $this->call('PUT', "$base/memberships/$memberId", 200, ['role' => 'member'], $owner);
        $teamId = (int) basename($base);
        $event = $this->call('POST', '/api/events', 201, [
            'title' => 'Practice '.$key, 'teamId' => $teamId, 'gameId' => $game['id'], 'eventTypeId' => $practice['id'],
            'startingSide' => 'CT', 'matchMode' => 'pcw', 'startsAt' => '2025-01-03T19:00:00Z', 'endsAt' => '2025-01-03T20:00:00Z',
        ], $owner);
        $path = '/api/events/'.$event['id'];
        $this->call('POST', "$path/publish", 200, ['lineup' => [$memberId, $ownerId]], $owner);
        $this->call('PATCH', $path, 403, ['description' => 'Unrelated'], $outsider);
        $saved = $this->call('PATCH', $path, 200, ['description' => 'Changed only this'], $owner);
        self::assertSame($event['startsAt'], $saved['startsAt']);
        self::assertSame('pcw', $saved['matchMode']);
        $this->call('PATCH', "$path/result", 200, [
            'roundsWon' => 16, 'roundsLost' => 14, 'roundHalves' => ['first' => ['won' => 6, 'lost' => 9], 'second' => ['won' => 10, 'lost' => 5]],
            'players' => [
                ['userId' => $memberId, 'frags' => 24, 'deaths' => 0, 'firstFrags' => 10, 'secondFrags' => 14],
                ['userId' => $ownerId, 'frags' => 5, 'deaths' => 10],
            ],
        ], $owner);
        $saved = $this->call('PATCH', "$path/result", 200, ['players' => [['userId' => $memberId, 'frags' => 25]]], $owner);
        self::assertSame(10, $saved['players'][0]['firstFrags']);
        self::assertSame(16, $saved['roundsWon']);
        self::assertCount(2, $saved['players']);
        $this->call('PATCH', "$path/result", 400, ['roundHalves' => ['second' => ['won' => 99]]], $owner);
        $comparison = $this->call('GET', "/api/stats/users/$memberId?mode=pcw&compareUserId=$ownerId&teamId=$teamId", 200, token: $member);
        self::assertTrue($comparison['evolution'][0]['ratioInfinite']);
        self::assertSame(.5, $comparison['comparisonEvolution'][0]['ratio']);
        $this->call('PATCH', "$path/result", 200, ['removePlayerIds' => [$ownerId]], $owner);
        self::assertCount(1, $this->call('GET', "$path/result", 200, token: $member)['players']);
        $stats = $this->call('GET', "/api/stats/teams/$teamId?mode=pcw", 200, token: $owner);
        self::assertSame(30, $stats['roundsWon'] + $stats['roundsLost']);
        self::assertSame(1, $stats['ranking'][0]['mvps']);
        self::assertTrue($stats['ranking'][0]['ratioInfinite']);
        self::assertEqualsWithDelta(25 / 30, $stats['ranking'][0]['kpr'], 0.00001);
        self::assertSame(6, $stats['sides']['CT']['roundsWon']);
        self::assertSame(10, $stats['sides']['TT']['roundsWon']);
        $overview = $this->call('GET', "/api/stats/overview?teamIds=$teamId&squadIds=&mode=pcw", 200, token: $root);
        self::assertSame('overview', $overview['scope']);
        self::assertSame(1, $overview['played']);
        self::assertSame(25, $overview['frags']);
        self::assertSame(0, $this->call('GET', '/api/stats/overview?teamIds=&squadIds=', 200, token: $root)['played']);
        $this->call('GET', "/api/stats/overview?teamIds=$teamId&squadIds=", 403, token: $outsider);
        $this->call('GET', "/api/stats/teams/$teamId?mode=pcw", 403, token: $outsider);
        $this->call('POST', '/api/catalog/batch', 400, ['entries' => [
            ['kind' => 'server', 'name' => $key], ['kind' => 'map', 'name' => 'Invalid', 'parentId' => null],
        ]], $root);
        $this->call('POST', '/api/catalog/batch', 201, ['entries' => [
            ['kind' => 'server', 'name' => $key], ['kind' => 'server', 'name' => "$key 2"],
        ]], $root);

        $notice = $this->call('POST', '/api/announcements', 201, ['title' => $key, 'body' => 'Notice', 'teamId' => $teamId], $owner);
        $announcement = '/api/announcements/'.$notice['id'];
        $this->call('PUT', "$announcement/dismiss", 409, token: $member);
        $this->call('PUT', "$announcement/read", 200, token: $member);
        $this->call('PUT', "$announcement/dismiss", 200, token: $member);
        $list = fn ($token) => array_column($this->call('GET', '/api/announcements?limit=100', 200, token: $token)['items'], 'id');
        self::assertNotContains($notice['id'], $list($member));
        self::assertContains($notice['id'], $list($owner));
        $this->call('DELETE', "$announcement/reads/$memberId", 204, token: $owner);
        self::assertContains($notice['id'], $list($member));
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
