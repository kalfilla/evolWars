<?php

namespace App\Controller;

use App\Domain\{Catalog, Dates, Input, Recurrence, Representation, Resources};
use App\Entity\{Announcement, Attendance, Event, Membership, ReadReceipt, Squad, Team, User};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\HttpKernel\Exception\{BadRequestHttpException, ConflictHttpException, NotFoundHttpException};
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class ResourceController extends AbstractController
{
    private const RESOURCE = 'users|teams|squads|announcements|events';

    public function __construct(
        private EntityManagerInterface $em,
        private Resources $resources,
        private UserPasswordHasherInterface $hasher,
        private Recurrence $recurrence,
        private Catalog $catalog,
        private \App\Domain\OpenSeries $series,
    ) {}

    #[Route('/api/{resource}', requirements: ['resource' => self::RESOURCE], methods: ['GET'])]
    public function index(string $resource, Request $request): JsonResponse
    {
        if ($resource === 'events') {
            $this->series->expand($this->getUser(), $request->query->all());
        }
        $page = $this->resources->list($resource, $request, $this->getUser());
        $page['items'] = array_map($this->present(...), $page['items']);
        return $this->json($page);
    }

    #[Route('/api/{resource}/{id}', requirements: ['resource' => self::RESOURCE, 'id' => '\d+'], methods: ['GET'])]
    public function show(string $resource, int $id): JsonResponse
    {
        $entity = $this->resources->find(Resources::CLASSES[$resource], $id);
        $this->denyAccessUnlessGranted('ver', $entity);
        if ($entity instanceof User && !$entity->active && !$this->isGranted('gestionar', $entity)) {
            throw new NotFoundHttpException();
        }
        $body = $this->present($entity);
        if ($entity instanceof Event) {
            $selected = $this->em->getRepository(Attendance::class)->findBy(['event' => $entity, 'selected' => true], ['id' => 'ASC']);
            $body['lineup'] = array_map(static fn (Attendance $entry) => [
                'userId' => $entry->user->id, 'displayName' => $entry->user->displayName,
            ], $selected);
        }
        return $this->json($body);
    }

    #[Route('/api/{resource}', requirements: ['resource' => self::RESOURCE], methods: ['POST'])]
    #[Route('/api/{resource}/{id}', requirements: ['resource' => self::RESOURCE, 'id' => '\d+'], methods: ['PATCH', 'PUT'])]
    public function save(string $resource, Request $request, ?int $id = null): JsonResponse
    {
        $class = Resources::CLASSES[$resource];
        $creating = $id === null;
        $entity = $creating ? new $class() : $this->resources->find($class, $id);
        return $this->em->wrapInTransaction(function () use ($resource, $request, $creating, $entity): JsonResponse {
            if (!$creating) {
                $this->em->refresh($entity, LockMode::PESSIMISTIC_WRITE);
            }
            if (!$creating) {
                $this->denyAccessUnlessGranted($entity instanceof Event ? 'organizar' : 'gestionar', $entity);
                if ($entity instanceof Event && !in_array($this->getUser()?->globalRole, ['admin', 'superadmin'], true)
                    && !$this->isGranted('poseer', $entity) && $entity->endsAt <= Dates::now()) {
                    throw $this->createAccessDeniedException('Past events can only be edited by global administrators or scope owners.');
                }
            } elseif (!$entity instanceof Event && !$entity instanceof Squad && !$entity instanceof Announcement) {
                $this->denyAccessUnlessGranted('gestionar');
            }
            $data = Input::body($request);
            $instances = [];
            match (true) {
                $entity instanceof User => $this->user($entity, $data, $creating),
                $entity instanceof Team => $this->team($entity, $data, $creating),
                $entity instanceof Squad => $this->squad($entity, $data, $creating),
                $entity instanceof Announcement => $this->announcement($entity, $data, $creating),
                $entity instanceof Event => $instances = $this->event($entity, $data, $creating),
            };

            $this->em->persist($entity);
            foreach ($instances as $instance) {
                $this->em->persist($instance);
            }
            $this->em->flush();
            $body = $this->present($entity);
            if ($instances) {
                $body['occurrenceIds'] = [$entity->id, ...array_column($instances, 'id')];
            }

            return $this->json($body, $creating ? 201 : 200, $creating ? ['Location' => "/api/$resource/".$entity->id] : []);
        });
    }

    #[Route('/api/{resource}/{id}', requirements: ['resource' => self::RESOURCE, 'id' => '\d+'], methods: ['DELETE'])]
    public function delete(string $resource, int $id): Response
    {
        $entity = $this->resources->find(Resources::CLASSES[$resource], $id);
        return $this->em->wrapInTransaction(function () use ($entity): Response {
            $this->em->refresh($entity, LockMode::PESSIMISTIC_WRITE);
            $this->denyAccessUnlessGranted(match (true) {
                $entity instanceof Event => 'organizar',
                $entity instanceof Team, $entity instanceof Squad => 'poseer',
                default => 'gestionar',
            }, $entity instanceof User ? null : $entity);

            if ($entity instanceof Event && ($entity->status !== 'draft' || $entity->occurrenceAt !== null)) {
                $this->cancel($entity);
            } elseif ($entity instanceof User) {
                $entity->active = false;
                $entity->calendarHash = null;
                $this->revokeRefresh($entity);
            } elseif ($entity instanceof Squad && $this->em->getRepository(Event::class)->count(['squad' => $entity])) {
                throw new ConflictHttpException('A squad with events cannot be deleted.');
            } else {
                $this->em->remove($entity);
            }
            $this->em->flush();
            return new Response(null, 204);
        });
    }

    private function present(object $entity): array
    {
        $result = Representation::of($entity, $entity instanceof User && $this->isGranted('gestionar', $entity));
        if ($entity instanceof User && $entity !== $this->getUser()) {
            unset($result['avatar'], $result['settings']);
        }
        if ($entity instanceof Team) {
            $result['standalone'] = !$this->em->getRepository(Squad::class)->count(['team' => $entity]);
            $result['hasOrganizers'] = (bool) $this->em->getRepository(Membership::class)->count(['team' => $entity, 'role' => 'war-arranger']);
            $result['hasEvents'] = (bool) $this->em->getRepository(Event::class)->count(['team' => $entity]);
        }
        if ($entity instanceof Event) {
            $attendance = $this->em->getRepository(Attendance::class)->findOneBy(['event' => $entity, 'user' => $this->getUser()]);
            $result['attendance'] = $attendance?->status === 'tentative' ? null : $attendance?->status;
            $result['selected'] = $attendance?->selected ?? false;
        } elseif ($entity instanceof Announcement) {
            $receipt = $this->em->getRepository(ReadReceipt::class)->findOneBy(['announcement' => $entity, 'user' => $this->getUser()]);
            $result['seenAt'] = $result['readAt'] = Representation::date($receipt?->seenAt);
            $result['hiddenAt'] = Representation::date($receipt?->hiddenAt);
            $result['active'] = $entity->expiresAt === null || $entity->expiresAt > Dates::now();
        }
        return $result;
    }

    private const PROFILE_FIELDS = [
        'firstName' => 100, 'lastName' => 150, 'address' => 255, 'province' => 100,
        'phone' => 40, 'website' => 255, 'steamId' => 100, 'description' => 4000,
    ];

    private function user(User $user, array $data, bool $creating): void
    {
        Input::only($data, [
            'username', 'displayName', 'email', 'password', 'currentPassword', 'globalRole', 'googleSubject',
            'active', 'avatar', 'settings', 'birthDate', ...array_keys(self::PROFILE_FIELDS),
        ]);
        $actor = $this->getUser();
        if (!$creating && $user->globalRole === 'superadmin' && $actor->globalRole !== 'superadmin') {
            throw $this->createAccessDeniedException();
        }
        foreach (self::PROFILE_FIELDS as $field => $limit) {
            if (array_key_exists($field, $data)) {
                $value = $data[$field] === null ? '' : trim(Input::text($data[$field], $field, $limit, 0));
                if ($field === 'website' && $value !== ''
                    && (!filter_var($value, FILTER_VALIDATE_URL) || !in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true))) {
                    throw new BadRequestHttpException('Enter a valid HTTP or HTTPS website URL.');
                }
                $user->$field = $value === '' ? null : $value;
            }
        }
        if (array_key_exists('birthDate', $data)) {
            $user->birthDate = $this->birthDate($data['birthDate']);
        }
        if ($creating || array_key_exists('username', $data)) {
            $user->username = Input::text($data['username'] ?? null, 'username', 100);
        }
        if ($creating || array_key_exists('email', $data)) {
            $email = Input::text($data['email'] ?? null, 'email', 254);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new BadRequestHttpException('The email address is invalid.');
            }
            $user->email = strtolower($email);
        }
        if ($creating || array_key_exists('displayName', $data)) {
            $user->displayName = Input::text($data['displayName'] ?? $user->username, 'displayName', 100);
        }
        if (array_key_exists('globalRole', $data) || array_key_exists('googleSubject', $data) || array_key_exists('active', $data)) {
            $this->denyAccessUnlessGranted('gestionar');
        }
        if (array_key_exists('globalRole', $data)) {
            $role = Input::choice($data['globalRole'], 'globalRole', ['member', 'admin', 'superadmin']);
            if ($role === 'superadmin' && $actor->globalRole !== 'superadmin') {
                throw $this->createAccessDeniedException();
            }
            $user->globalRole = $role;
        }
        if (array_key_exists('googleSubject', $data)) {
            $user->googleSubject = $data['googleSubject'] === null ? null : Input::text($data['googleSubject'], 'googleSubject', 255);
        }
        if (array_key_exists('active', $data)) {
            $user->active = Input::boolean($data['active'], 'active');
        }
        if (array_key_exists('password', $data)) {
            if (!$creating && $user === $actor && $user->password !== null) {
                $current = Input::text($data['currentPassword'] ?? null, 'contraseña actual', 72);
                if (strlen($current) > 72 || !$this->hasher->isPasswordValid($user, $current)) {
                    throw new BadRequestHttpException('The current password is incorrect.');
                }
            }
            $password = Input::text($data['password'], 'password', 72, 12);
            if (strlen($password) > 72) {
                throw new BadRequestHttpException('The password cannot exceed 72 bytes.');
            }
            $user->password = $this->hasher->hashPassword($user, $password);
        }
        if (array_key_exists('avatar', $data)) {
            if ($user !== $this->getUser()) {
                throw $this->createAccessDeniedException();
            }
            $user->avatar = $this->avatar($data['avatar']);
        }
        if (array_key_exists('settings', $data)) {
            if ($user !== $this->getUser()) {
                throw $this->createAccessDeniedException();
            }
            if (!is_array($data['settings'])) {
                throw new BadRequestHttpException('Settings must be an object.');
            }
            Input::only($data['settings'], ['theme', 'density', 'eventsView']);
            foreach (['theme' => ['light', 'dark'], 'density' => ['compact', 'standard', 'comfortable'], 'eventsView' => ['list', 'calendar']] as $setting => $values) {
                if (array_key_exists($setting, $data['settings'])) {
                    $user->settings[$setting] = Input::choice($data['settings'][$setting], $setting, $values);
                }
            }
        }
        if (!$user->password && !$user->googleSubject) {
            throw new BadRequestHttpException('The account requires a password or a Google identity.');
        }
        if (!$creating && (!$user->active || array_intersect(['password', 'googleSubject', 'globalRole'], array_keys($data)))) {
            $this->revokeRefresh($user);
        }
        if (!$user->active) {
            $user->calendarHash = null;
        }
    }

    private function birthDate(mixed $value): ?\DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_string($value) && preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));
            if ($date && $date->format('Y-m-d') === $value && !str_starts_with($value, '0000-')
                && $date <= Dates::now()) {
                return $date;
            }
        }
        throw new BadRequestHttpException('The birth date must be valid and cannot be in the future.');
    }

    private function avatar(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $prefix = 'data:image/jpeg;base64,';
        if (is_string($value) && strlen($value) <= 180000 && str_starts_with($value, $prefix)) {
            $bytes = base64_decode(substr($value, strlen($prefix)), true);
            $size = $bytes === false ? false : @getimagesizefromstring($bytes);
            if ($size && $size[0] === 256 && $size[1] === 256 && $size[2] === IMAGETYPE_JPEG) {
                return $prefix.base64_encode($bytes);
            }
        }

        throw new BadRequestHttpException('The avatar must be a 256 × 256 pixel JPEG image.');
    }

    private function revokeRefresh(User $user): void
    {
        foreach ($this->em->getRepository(\App\Entity\RefreshToken::class)->findBy(['user' => $user]) as $token) {
            $this->em->remove($token);
        }
    }

    private function team(Team $team, array $data, bool $creating): void
    {
        Input::only($data, ['name', 'gameIds', 'serverIds']);
        if (array_key_exists('gameIds', $data)) {
            $team->gameIds = $this->catalog->ids($data['gameIds'], 'game');
            if (!$team->gameIds) {
                throw new BadRequestHttpException('Assign at least one game to the team.');
            }
        }
        if (array_key_exists('serverIds', $data)) {
            $team->serverIds = $this->catalog->ids($data['serverIds'], 'server');
        }
        if ($creating || array_key_exists('name', $data)) {
            $team->name = Input::text($data['name'] ?? null, 'name', 100);
        }
    }

    private function squad(Squad $squad, array $data, bool $creating): void
    {
        Input::only($data, ['name', 'teamId', 'serverIds']);
        if (array_key_exists('serverIds', $data)) {
            $squad->serverIds = $this->catalog->ids($data['serverIds'], 'server');
        }
        if ($creating || array_key_exists('name', $data)) {
            $squad->name = Input::text($data['name'] ?? null, 'name', 100);
        }
        if ($creating || array_key_exists('teamId', $data)) {
            if (!$creating) {
                $this->denyAccessUnlessGranted('poseer', $squad);
            }
            $team = $this->resources->find(Team::class, Input::number($data['teamId'] ?? null, 'teamId', min: 1));
            $this->denyAccessUnlessGranted($creating ? 'gestionar' : 'poseer', $team);
            if (!$creating) {
                if ($squad->team !== $team) {
                    throw new ConflictHttpException('Use the conversion endpoint to change a squad scope.');
                }
                return;
            }
            $this->em->refresh($team, LockMode::PESSIMISTIC_WRITE);
            $this->denyAccessUnlessGranted('gestionar', $team);
            if ($this->em->getRepository(Event::class)->count(['team' => $team])) {
                throw new ConflictHttpException('Convert the team history into a squad first.');
            }
            if ($this->em->getRepository(Membership::class)->count(['team' => $team, 'role' => 'war-arranger'])) {
                throw new ConflictHttpException('Convert the team organizer permissions into a squad first.');
            }
            $squad->team = $team;
        }
    }

    private function announcement(Announcement $notice, array $data, bool $creating): void
    {
        Input::only($data, ['title', 'body', 'priority', 'priorityId', 'expiresAt', 'teamId', 'squadId', 'contentType', 'bodyFormat', 'emailRequested']);
        if ($creating || array_intersect(['teamId', 'squadId'], array_keys($data))) {
            if (isset($data['teamId']) && isset($data['squadId'])) {
                throw new BadRequestHttpException('Choose a Team, a Squad, or global scope.');
            }
            $team = isset($data['teamId']) ? $this->resources->find(Team::class, Input::number($data['teamId'], 'teamId', min: 1)) : null;
            $squad = isset($data['squadId']) ? $this->resources->find(Squad::class, Input::number($data['squadId'], 'squadId', min: 1)) : null;
            $this->denyAccessUnlessGranted('gestionar', $squad ?? $team);
            $notice->team = $team;
            $notice->squad = $squad;
        }
        foreach (['title' => 200, 'body' => 20000] as $field => $limit) {
            if ($creating || array_key_exists($field, $data)) {
                $notice->$field = Input::text($data[$field] ?? null, $field, $limit, $field === 'body' ? 0 : 1);
            }
        }
        if (array_key_exists('contentType', $data)) {
            $notice->contentType = Input::choice($data['contentType'], 'contentType', ['simple', 'rich']);
        }
        if (array_key_exists('bodyFormat', $data)) {
            $notice->bodyFormat = Input::choice($data['bodyFormat'], 'bodyFormat', ['markdown', 'html']);
        }
        if ($notice->bodyFormat === 'html') {
            $config = (new HtmlSanitizerConfig())->allowSafeElements()->allowStaticElements();
            $notice->body = (new HtmlSanitizer($config))->sanitize($notice->body);
        }
        if (array_key_exists('emailRequested', $data)) {
            $notice->emailRequested = Input::boolean($data['emailRequested'], 'emailRequested');
        }
        if ($creating) {
            $notice->author = $this->getUser();
            $notice->createdAt = Dates::now();
        }
        if (array_key_exists('priority', $data)) {
            $notice->priority = Input::number($data['priority'], 'priority', 2);
        }
        if (array_key_exists('priorityId', $data)) {
            $notice->priorityEntry = $data['priorityId'] === null ? null : $this->catalog->entry($data['priorityId'], 'priority');
            if ($notice->priorityEntry) {
                $notice->priority = match ($notice->priorityEntry->code) { '0' => 0, '1' => 1, default => 2 };
            }
        }
        if (array_key_exists('expiresAt', $data)) {
            $notice->expiresAt = $data['expiresAt'] === null ? null : Dates::utc(Dates::parse($data['expiresAt']));
        }
    }

    private function event(Event $event, array $data, bool $creating): array
    {
        foreach (['start' => 'startsAt', 'end' => 'endsAt'] as $alias => $field) {
            if (array_key_exists($alias, $data)) {
                $data[$field] ??= $data[$alias];
                unset($data[$alias]);
            }
        }
        if (($data['recurrence'] ?? null) === null) {
            unset($data['recurrence']);
        }
        Input::only($data, ['squadId', 'teamId', 'gameId', 'eventTypeId', 'mapId', 'serverId', 'difficultyId', 'title', 'type', 'startsAt', 'endsAt', 'description', 'comments', 'opponent', 'server', 'map', 'startingSide', 'matchMode', ...($creating ? ['recurrence'] : [])]);
        if (!$creating && $event->status === 'cancelled') {
            throw new ConflictHttpException('The event is cancelled.');
        }
        if ($creating) {
            $event->author = $this->getUser();
        }
        if ($creating || isset($data['squadId']) || isset($data['teamId'])) {
            if (isset($data['squadId']) === isset($data['teamId'])) {
                throw new BadRequestHttpException('Specify a squad or a standalone team.');
            }
            $field = isset($data['squadId']) ? 'squadId' : 'teamId';
            $scope = $this->resources->find($field === 'squadId' ? Squad::class : Team::class,
                Input::number($data[$field], $field, min: 1));
            if ($creating) {
                $this->em->refresh($scope, LockMode::PESSIMISTIC_WRITE);
            }
            $this->denyAccessUnlessGranted('organizar', $scope);
            if (!$creating && $scope !== $event->scope()) {
                throw new ConflictHttpException('Use the conversion endpoint to change the scope of an existing event.');
            }
            if ($scope instanceof Team && $this->em->getRepository(Squad::class)->count(['team' => $scope])) {
                throw new ConflictHttpException('This team organizes events through squads.');
            }
            $event->squad = $scope instanceof Squad ? $scope : null;
            $event->team = $scope instanceof Team ? $scope : null;
        }
        if ($creating || array_key_exists('title', $data)) {
            $event->title = Input::text($data['title'] ?? null, 'title', 160);
        }
        if (($creating && !isset($data['eventTypeId'])) || array_key_exists('type', $data)) {
            $type = Input::choice($data['type'] ?? null, 'type', ['war', 'training', 'other']);
            $event->type = $type;
        }
        foreach (['description' => 10000, 'comments' => 10000, 'opponent' => 160, 'server' => 255, 'map' => 160] as $field => $limit) {
            if (array_key_exists($field, $data)) {
                $event->$field = Input::text($data[$field], $field, $limit, 0);
            }
        }
        $this->catalog->apply($event, $data, $creating);
        foreach (['startingSide' => ['CT', 'TT'], 'matchMode' => ['official', 'pcw']] as $field => $choices) {
            if (array_key_exists($field, $data)) {
                $event->$field = $data[$field] === null ? null : Input::choice($data[$field], $field, $choices);
            }
        }
        if ($event->startingSide !== null || $event->matchMode !== null) {
            if (!in_array($event->game?->code, ['CS2', 'CS:GO', 'CS:Source'], true)) {
                throw new BadRequestHttpException('Side and match mode require a Counter-Strike game.');
            }
            if ($event->matchMode !== null && $event->type !== ($event->matchMode === 'pcw' ? 'training' : 'war')) {
                throw new BadRequestHttpException('Match mode must agree with the event type.');
            }
        }
        if ($event->roundsWon !== null && !$event->canRecordResult()) {
            throw new ConflictHttpException('An event with a recorded result must remain eligible for results.');
        }
        $localStart = null;
        foreach (['startsAt', 'endsAt'] as $field) {
            if ($creating || array_key_exists($field, $data)) {
                $date = Dates::parse($data[$field] ?? null);
                $event->$field = Dates::utc($date);
                if ($field === 'startsAt') {
                    $localStart = $date;
                }
            }
        }
        if ($event->startsAt >= $event->endsAt) {
            throw new BadRequestHttpException('The event end time must be after its start time.');
        }
        $event->updatedAt = Dates::now();
        ++$event->revision;
        if (!array_key_exists('recurrence', $data)) {
            return [];
        }
        if (!is_array($data['recurrence']) || array_is_list($data['recurrence'])) {
            throw new BadRequestHttpException('recurrence must be an object.');
        }
        $rule = $data['recurrence'];
        if (array_key_exists('days', $rule)) {
            $rule['weekdays'] ??= $rule['days'];
            unset($rule['days']);
        }
        $event->series = bin2hex(random_bytes(16));
        if (!isset($rule['until']) && !isset($rule['count'])) {
            $this->series->configure($event, $localStart, $rule);
            return [];
        }
        $dates = $this->recurrence->dates($localStart, $rule);
        $duration = $event->startsAt->diff($event->endsAt);
        $instances = [];
        foreach (array_slice($dates, 1) as $date) {
            $instance = clone $event;
            $instance->startsAt = Dates::utc($date);
            $instance->endsAt = $instance->startsAt->add($duration);
            $instances[] = $instance;
        }
        return $instances;
    }

    private function cancel(Event $event): void
    {
        if ($event->roundsWon !== null) {
            throw new ConflictHttpException('An event with a recorded result cannot be cancelled.');
        }
        if ($event->status !== 'cancelled') {
            $event->status = 'cancelled';
            $event->updatedAt = Dates::now();
            ++$event->revision;
        }
    }
}
