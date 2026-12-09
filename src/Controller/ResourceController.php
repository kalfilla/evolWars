<?php

namespace App\Controller;

use App\Domain\{Dates, Input, Recurrence, Representation, Resources};
use App\Entity\{Announcement, Attendance, Event, ReadReceipt, Squad, Team, User};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\HttpKernel\Exception\{BadRequestHttpException, ConflictHttpException, NotFoundHttpException};
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class ResourceController extends AbstractController
{
    private const RESOURCE = 'users|teams|squads|announcements|events';

    public function __construct(
        private EntityManagerInterface $em,
        private Resources $resources,
        private UserPasswordHasherInterface $hasher,
        private Recurrence $recurrence,
    ) {}

    #[Route('/api/{resource}', requirements: ['resource' => self::RESOURCE], methods: ['GET'])]
    public function index(string $resource, Request $request): JsonResponse
    {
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
            } elseif (!$entity instanceof Event && !$entity instanceof Squad) {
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

            if ($entity instanceof Event && $entity->status !== 'draft') {
                $this->cancel($entity);
            } elseif ($entity instanceof User) {
                $entity->active = false;
                $entity->calendarHash = null;
                $this->revokeRefresh($entity);
            } elseif ($entity instanceof Squad && $this->em->getRepository(Event::class)->count(['squad' => $entity])) {
                throw new ConflictHttpException('No se puede borrar una escuadra con eventos.');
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
        if ($entity instanceof Event) {
            $attendance = $this->em->getRepository(Attendance::class)->findOneBy(['event' => $entity, 'user' => $this->getUser()]);
            $result['attendance'] = $attendance?->status;
            $result['selected'] = $attendance?->selected ?? false;
        } elseif ($entity instanceof Announcement) {
            $receipt = $this->em->getRepository(ReadReceipt::class)->findOneBy(['announcement' => $entity, 'user' => $this->getUser()]);
            $result['seenAt'] = $result['readAt'] = Representation::date($receipt?->seenAt);
            $result['hiddenAt'] = Representation::date($receipt?->hiddenAt);
            $result['active'] = $entity->expiresAt === null || $entity->expiresAt > Dates::now();
        }
        return $result;
    }

    private function user(User $user, array $data, bool $creating): void
    {
        Input::only($data, ['username', 'displayName', 'email', 'password', 'globalRole', 'googleSubject', 'active']);
        if ($creating || array_key_exists('username', $data)) {
            $user->username = Input::text($data['username'] ?? null, 'username', 100);
        }
        if ($creating || array_key_exists('email', $data)) {
            $email = Input::text($data['email'] ?? null, 'email', 254);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new BadRequestHttpException('El correo electrónico no es válido.');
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
            $user->globalRole = Input::choice($data['globalRole'], 'globalRole', ['member', 'admin', 'superadmin']);
        }
        if (array_key_exists('googleSubject', $data)) {
            $user->googleSubject = $data['googleSubject'] === null ? null : Input::text($data['googleSubject'], 'googleSubject', 255);
        }
        if (array_key_exists('active', $data)) {
            $user->active = Input::boolean($data['active'], 'active');
        }
        if (array_key_exists('password', $data)) {
            $password = Input::text($data['password'], 'password', 72, 12);
            if (strlen($password) > 72) {
                throw new BadRequestHttpException('La contraseña no puede superar los 72 bytes.');
            }
            $user->password = $this->hasher->hashPassword($user, $password);
        }
        if (!$user->password && !$user->googleSubject) {
            throw new BadRequestHttpException('La cuenta necesita una contraseña o una identidad de Google.');
        }
        if (!$creating && (!$user->active || array_intersect(['password', 'googleSubject', 'globalRole'], array_keys($data)))) {
            $this->revokeRefresh($user);
        }
        if (!$user->active) {
            $user->calendarHash = null;
        }
    }

    private function revokeRefresh(User $user): void
    {
        foreach ($this->em->getRepository(\App\Entity\RefreshToken::class)->findBy(['user' => $user]) as $token) {
            $this->em->remove($token);
        }
    }

    private function team(Team $team, array $data, bool $creating): void
    {
        Input::only($data, ['name']);
        if ($creating || array_key_exists('name', $data)) {
            $team->name = Input::text($data['name'] ?? null, 'name', 100);
        }
    }

    private function squad(Squad $squad, array $data, bool $creating): void
    {
        Input::only($data, ['name', 'teamId']);
        if ($creating || array_key_exists('name', $data)) {
            $squad->name = Input::text($data['name'] ?? null, 'name', 100);
        }
        if ($creating || array_key_exists('teamId', $data)) {
            if (!$creating) {
                $this->denyAccessUnlessGranted('poseer', $squad);
            }
            $team = $this->resources->find(Team::class, Input::number($data['teamId'] ?? null, 'teamId', min: 1));
            $this->denyAccessUnlessGranted($creating ? 'gestionar' : 'poseer', $team);
            $squad->team = $team;
        }
    }

    private function announcement(Announcement $notice, array $data, bool $creating): void
    {
        Input::only($data, ['title', 'body', 'priority', 'expiresAt']);
        foreach (['title' => 200, 'body' => 20000] as $field => $limit) {
            if ($creating || array_key_exists($field, $data)) {
                $notice->$field = Input::text($data[$field] ?? null, $field, $limit);
            }
        }
        if ($creating) {
            $notice->author = $this->getUser();
            $notice->createdAt = Dates::now();
        }
        if (array_key_exists('priority', $data)) {
            $notice->priority = Input::number($data['priority'], 'priority', 2);
        }
        if (array_key_exists('expiresAt', $data)) {
            $notice->expiresAt = $data['expiresAt'] === null ? null : Dates::utc(Dates::parse($data['expiresAt']));
        }
    }

    private function event(Event $event, array $data, bool $creating): array
    {
        foreach (['start' => 'startsAt', 'end' => 'endsAt', 'category' => 'difficulty'] as $alias => $field) {
            if (array_key_exists($alias, $data)) {
                $data[$field] ??= $data[$alias];
                unset($data[$alias]);
            }
        }
        if (($data['recurrence'] ?? null) === null) {
            unset($data['recurrence']);
        }
        Input::only($data, ['squadId', 'title', 'type', 'startsAt', 'endsAt', 'description', 'comments', 'opponent', 'difficulty', 'server', 'map', ...($creating ? ['recurrence'] : [])]);
        if (!$creating && $event->status === 'cancelled') {
            throw new ConflictHttpException('El evento está cancelado.');
        }
        if ($creating) {
            $event->author = $this->getUser();
        }
        if ($creating || array_key_exists('squadId', $data)) {
            $squad = $this->resources->find(Squad::class, Input::number($data['squadId'] ?? null, 'squadId', min: 1));
            $this->denyAccessUnlessGranted('organizar', $squad);
            if (!$creating && $squad !== $event->squad) {
                throw new ConflictHttpException('No se puede cambiar la escuadra de un evento existente.');
            }
            $event->squad = $squad;
        }
        if ($creating || array_key_exists('title', $data)) {
            $event->title = Input::text($data['title'] ?? null, 'title', 160);
        }
        if ($creating || array_key_exists('type', $data)) {
            $type = Input::choice($data['type'] ?? null, 'type', ['war', 'training', 'other']);
            if ($event->roundsWon !== null && $type !== 'war') {
                throw new ConflictHttpException('Un encuentro con resultado debe conservar su tipo.');
            }
            $event->type = $type;
        }
        foreach (['description' => 10000, 'comments' => 10000, 'opponent' => 160, 'difficulty' => 100, 'server' => 255, 'map' => 160] as $field => $limit) {
            if (array_key_exists($field, $data)) {
                $event->$field = Input::text($data[$field], $field, $limit, 0);
            }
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
            throw new BadRequestHttpException('endsAt debe ser posterior a startsAt.');
        }
        $event->updatedAt = Dates::now();
        ++$event->revision;
        if (!array_key_exists('recurrence', $data)) {
            return [];
        }
        if (!is_array($data['recurrence']) || array_is_list($data['recurrence'])) {
            throw new BadRequestHttpException('recurrence debe ser un objeto.');
        }
        $rule = $data['recurrence'];
        if (array_key_exists('days', $rule)) {
            $rule['weekdays'] ??= $rule['days'];
            unset($rule['days']);
        }
        $dates = $this->recurrence->dates($localStart, $rule);
        $event->series = bin2hex(random_bytes(16));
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
            throw new ConflictHttpException('No se puede cancelar un encuentro con resultado registrado.');
        }
        if ($event->status !== 'cancelled') {
            $event->status = 'cancelled';
            $event->updatedAt = Dates::now();
            ++$event->revision;
        }
    }
}
