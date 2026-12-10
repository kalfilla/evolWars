<?php

namespace App\Feature\Events\Controller;

use App\Core\DateTime\Dates;
use App\Core\Api\Input;
use App\Core\Api\Pagination;
use App\Core\Api\Representation;
use App\Core\Api\Resources;
use App\Feature\Announcements\Entity\Announcement;
use App\Feature\Events\Entity\Attendance;
use App\Feature\Catalog\Entity\CatalogEntry;
use App\Feature\Events\Entity\Event;
use App\Feature\Events\Entity\PlayerResult;
use App\Feature\Users\Entity\User;
use App\Core\Security\ScopeVoter;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\HttpKernel\Exception\{BadRequestHttpException, ConflictHttpException};
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/events/{id}', requirements: ['id' => '\d+'])]
/** Handles event updates, attendance, publication, and match-result endpoints. */
final class EventController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private Resources $resources) {}

    #[Route('/attendance', methods: ['PUT'])]
    public function respond(int $id, Request $request): JsonResponse
    {
        $event = $this->resources->find(Event::class, $id);
        $this->denyAccessUnlessGranted('ver', $event);
        $data = Input::body($request);
        Input::only($data, ['status']);
        $status = Input::choice($data['status'] ?? null, 'status', ['confirmed', 'declined']);
        return $this->em->wrapInTransaction(function () use ($event, $status): JsonResponse {
            $this->em->refresh($event, LockMode::PESSIMISTIC_WRITE);
            if ($event->status !== 'published' || $event->startsAt <= Dates::now()) {
                throw new ConflictHttpException('Attendance can only be submitted for published events that have not started.');
            }
            $attendance = $this->attendance($event, $this->getUser());
            $attendance->status = $status;
            $attendance->updatedAt = Dates::now();

            return $this->json(['status' => $status, 'updatedAt' => Representation::date($attendance->updatedAt)]);
        });
    }

    #[Route('/attendance', methods: ['GET'])]
    public function responses(int $id, Request $request): JsonResponse
    {
        $event = $this->resources->find(Event::class, $id);
        $this->denyAccessUnlessGranted('organizar', $event);
        $params = $request->query->all();
        Input::only($params, ['page', 'limit', 'status']);
        $page = Input::queryInt($params['page'] ?? '1', 'page', 1000000);
        $limit = Pagination::limit($params['limit'] ?? null);
        $filter = ['event' => $event];
        if (isset($params['status'])) {
            $filter['status'] = Input::choice($params['status'], 'status', ['confirmed', 'declined']);
        }
        $repository = $this->em->getRepository(Attendance::class);
        $rows = $repository->findBy($filter, ['id' => 'ASC'], $limit, ($page - 1) * $limit);

        return $this->json([
            'items' => array_map(static fn (Attendance $row) => [
                'userId' => $row->user->id, 'displayName' => $row->user->displayName ?: $row->user->username, 'status' => $row->status === 'tentative' ? null : $row->status, 'selected' => $row->selected,
                'updatedAt' => Representation::date($row->updatedAt),
            ], $rows),
            'total' => $repository->count($filter), 'page' => $page, 'limit' => $limit,
            'pages' => Pagination::pages($repository->count($filter), $limit),
        ]);
    }

    #[Route('/attendance/{userId}', requirements: ['userId' => '\\d+'], methods: ['PUT'])]
    public function addAttendee(int $id, int $userId, ScopeVoter $scope): JsonResponse
    {
        $event = $this->resources->find(Event::class, $id);
        $this->denyAccessUnlessGranted('organizar', $event);
        if ($event->status === 'cancelled' || $event->roundsWon !== null) {
            throw new ConflictHttpException('Attendance cannot be changed for cancelled or completed events.');
        }
        $user = $this->participant($event, $userId, $scope);
        $attendance = $this->attendance($event, $user);
        $attendance->updatedAt = Dates::now();
        $this->em->flush();
        return $this->json(['userId' => $user->id, 'displayName' => $user->displayName ?: $user->username,
            'status' => $attendance->status, 'selected' => $attendance->selected, 'updatedAt' => Representation::date($attendance->updatedAt)]);
    }

    #[Route('/attendance/{userId}', requirements: ['userId' => '\\d+'], methods: ['DELETE'])]
    public function removeAttendee(int $id, int $userId): \Symfony\Component\HttpFoundation\Response
    {
        $event = $this->resources->find(Event::class, $id);
        $this->denyAccessUnlessGranted('organizar', $event);
        if ($event->roundsWon !== null) {
            throw new ConflictHttpException('Attendance history cannot be changed after a result is recorded.');
        }
        $user = $this->resources->find(User::class, $userId);
        $attendance = $this->em->getRepository(Attendance::class)->findOneBy(['event' => $event, 'user' => $user]);
        if ($attendance) $this->em->remove($attendance);
        $this->em->flush();
        return new \Symfony\Component\HttpFoundation\Response(null, 204);
    }

    #[Route('/publish', methods: ['POST'])]
    public function publish(int $id, Request $request, ScopeVoter $scope): JsonResponse
    {
        $event = $this->resources->find(Event::class, $id);
        $this->denyAccessUnlessGranted('organizar', $event);
        $data = Input::body($request);
        Input::only($data, ['lineup', 'series']);
        $all = Input::boolean($data['series'] ?? false, 'series');
        $lineup = isset($data['lineup']) ? $this->list($data['lineup'], 'lineup') : null;
        return $this->em->wrapInTransaction(function () use ($event, $scope, $all, $lineup): JsonResponse {
            $targets = $all && $event->series
                ? $this->em->getRepository(Event::class)->findBy(['series' => $event->series], ['id' => 'ASC'])
                : [$event];
            foreach ($targets as $target) {
                $this->em->refresh($target, LockMode::PESSIMISTIC_WRITE);
                $this->denyAccessUnlessGranted('organizar', $target);
                if ($all && $target->repeatRule !== null) {
                    $target->repeatRule['published'] = true;
                    if ($lineup !== null) {
                        $target->repeatRule['lineup'] = $lineup;
                    }
                }
                if ($target->status === 'cancelled' || $target->roundsWon !== null) {
                    if ($target === $event) {
                        throw new ConflictHttpException('A cancelled event or an event with a recorded result cannot be published.');
                    }
                    continue;
                }
                $target->status = 'published';
                $target->updatedAt = Dates::now();
                ++$target->revision;
                if ($lineup !== null) {
                    $this->selectLineup($target, $lineup, $scope);
                }
                $this->ensureEventNotice($target);
            }

            return $this->json(Representation::of($event));
        });
    }

    private function ensureEventNotice(Event $event): void
    {
        $existing = $this->em->getRepository(Announcement::class)->findOneBy(['generatedEvent' => $event]);
        if ($existing) {
            return;
        }
        $notice = new Announcement();
        $notice->generatedEvent = $event;
        $notice->team = $event->team;
        $notice->squad = $event->squad;
        $notice->author = $this->getUser();
        $notice->title = 'Nueva convocatoria: '.$event->title;
        $notice->body = sprintf('%s · %s · %s', $event->game?->name ?? 'Evento', $event->startsAt->format('d/m/Y H:i'), $event->opponent ?: 'sin rival indicado');
        $notice->priority = 2;
        $notice->priorityEntry = $this->em->getRepository(CatalogEntry::class)->findOneBy(['kind' => 'priority', 'code' => '2']);
        $notice->contentType = 'simple';
        $notice->bodyFormat = 'markdown';
        $notice->createdAt = Dates::now();
        $this->em->persist($notice);
    }

    #[Route('/result', methods: ['PUT', 'PATCH'])]
    public function result(int $id, Request $request, ScopeVoter $scope): JsonResponse
    {
        $event = $this->resources->find(Event::class, $id);
        $this->denyAccessUnlessGranted('organizar', $event);
        $data = Input::body($request);
        Input::only($data, ['roundsWon', 'roundsLost', 'roundHalves', 'players', 'removePlayerIds']);
        $players = $this->list($data['players'] ?? [], 'players');
        $remove = $this->list($data['removePlayerIds'] ?? [], 'removePlayerIds');

        return $this->em->wrapInTransaction(function () use ($event, $scope, $data, $players, $remove, $request): JsonResponse {
            $this->em->refresh($event, LockMode::PESSIMISTIC_WRITE);
            $this->denyAccessUnlessGranted('organizar', $event);
            if (!$event->canRecordResult() || $event->status !== 'published' || $event->endsAt > Dates::now()) {
                throw new ConflictHttpException('A result requires an eligible published event that has ended.');
            }
            foreach (['roundsWon', 'roundsLost'] as $field) {
                if ($event->$field === null || array_key_exists($field, $data)) {
                    $event->$field = Input::number($data[$field] ?? null, $field, 1000);
                }
            }
            if (array_key_exists('roundHalves', $data)) {
                $halves = $data['roundHalves'];
                if (is_array($halves) && !array_is_list($halves)) {
                    $previous = $event->roundHalves ?? [];
                    foreach ($halves as $key => $half) {
                        if (is_array($half) && !array_is_list($half) && isset($previous[$key])) {
                            $halves[$key] = $half + $previous[$key];
                        }
                    }
                    $halves += $previous;
                }
                $event->roundHalves = $this->roundHalves($halves);
            }
            $halves = $event->roundHalves ?? [];
            if (array_sum(array_column($halves, 'won')) > $event->roundsWon
                || array_sum(array_column($halves, 'lost')) > $event->roundsLost) {
                throw new BadRequestHttpException('Half scores cannot exceed the final score.');
            }
            $event->updatedAt = Dates::now();
            ++$event->revision;
            $existing = [];
            foreach ($this->em->getRepository(PlayerResult::class)->findBy(['event' => $event]) as $row) {
                $existing[$row->user->id] = $row;
            }
            $updated = [];
            $remove = array_map(static fn ($id) => Input::number($id, 'removePlayerIds', min: 1), $remove);
            foreach ($players as $input) {
                if (!is_array($input) || array_is_list($input)) {
                    throw new BadRequestHttpException('Each player must be an object.');
                }
                $fields = ['frags', 'deaths', 'firstFrags', 'secondFrags', 'firstDeaths', 'secondDeaths'];
                Input::only($input, ['userId', ...$fields]);
                $userId = Input::number($input['userId'] ?? null, 'userId', min: 1);
                if (isset($updated[$userId]) || in_array($userId, $remove, true)) {
                    throw new BadRequestHttpException('A player cannot appear more than once or be updated and removed together.');
                }
                $row = $existing[$userId] ?? new PlayerResult();
                $row->event = $event;
                if (!isset($existing[$userId])) {
                    $row->user = $this->participant($event, $userId, $scope);
                    if ($request->isMethod('PATCH') && !$this->em->getRepository(Attendance::class)
                        ->findOneBy(['event' => $event, 'user' => $row->user, 'selected' => true])) {
                        throw new BadRequestHttpException('New player results require a player in the lineup.');
                    }
                }
                foreach ($fields as $field) {
                    if (array_key_exists($field, $input) || (!isset($existing[$userId]) && in_array($field, ['frags', 'deaths'], true))) {
                        $row->$field = ($input[$field] ?? null) === null && !in_array($field, ['frags', 'deaths'], true)
                            ? null : Input::number($input[$field] ?? null, $field, 100000);
                    }
                }
                foreach (['frags' => 'Frags', 'deaths' => 'Deaths'] as $total => $suffix) {
                    if (($row->{'first'.$suffix} ?? 0) + ($row->{'second'.$suffix} ?? 0) > $row->$total) {
                        throw new BadRequestHttpException('Player half statistics cannot exceed the total.');
                    }
                }
                $this->em->persist($row);
                $updated[$userId] = $row;
            }
            foreach ($remove as $userId) {
                if (isset($existing[$userId])) {
                    $this->em->remove($existing[$userId]);
                    unset($existing[$userId]);
                }
            }

            return $this->json($this->resultData($event, $updated + $existing));
        });
    }

    #[Route('/result', methods: ['GET'])]
    public function showResult(int $id): JsonResponse
    {
        $event = $this->resources->find(Event::class, $id);
        $this->denyAccessUnlessGranted('ver', $event);
        if ($event->roundsWon === null) {
            throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
        }
        return $this->json($this->resultData($event, $this->em->getRepository(PlayerResult::class)->findBy(['event' => $event])));
    }

    private function roundHalves(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }
        if (!is_array($value) || array_is_list($value)) {
            throw new BadRequestHttpException('roundHalves must contain the first and second half scores.');
        }
        Input::only($value, ['first', 'second']);
        $halves = [];
        foreach (['first', 'second'] as $half) {
            $entry = $value[$half] ?? null;
            if ($entry === null) {
                continue;
            }
            if (!is_array($entry) || array_is_list($entry)) {
                throw new BadRequestHttpException('Each half score must be an object.');
            }
            Input::only($entry, ['won', 'lost']);
            $halves[$half] = ['won' => Input::number($entry['won'] ?? null, 'won', 1000), 'lost' => Input::number($entry['lost'] ?? null, 'lost', 1000)];
        }
        return $halves ?: null;
    }

    private function resultData(Event $event, array $rows): array
    {
        return [
            'roundsWon' => $event->roundsWon, 'roundsLost' => $event->roundsLost, 'roundHalves' => $event->roundHalves,
            'players' => array_values(array_map(static fn (PlayerResult $row): array => [
                'userId' => $row->user->id, 'displayName' => $row->user->displayName ?: $row->user->username,
                'frags' => $row->frags, 'deaths' => $row->deaths, 'firstFrags' => $row->firstFrags,
                'secondFrags' => $row->secondFrags, 'firstDeaths' => $row->firstDeaths, 'secondDeaths' => $row->secondDeaths,
            ], $rows)),
        ];
    }

    private function selectLineup(Event $event, array $lineup, ScopeVoter $scope): void
    {
        foreach ($this->em->getRepository(Attendance::class)->findBy(['event' => $event, 'selected' => true]) as $attendance) {
            $attendance->selected = false;
        }
        $seen = [];
        foreach ($lineup as $id) {
            $id = Input::number($id, 'lineup', min: 1);
            if (isset($seen[$id])) {
                throw new BadRequestHttpException('The lineup contains duplicate players.');
            }
            $seen[$id] = true;
            $attendance = $this->attendance($event, $this->participant($event, $id, $scope));
            $attendance->selected = true;
            $attendance->updatedAt = Dates::now();
        }
    }

    private function participant(Event $event, int $id, ScopeVoter $scope): User
    {
        $user = $this->resources->find(User::class, $id);
        $attendance = $this->em->getRepository(Attendance::class)->findOneBy(['event' => $event, 'user' => $user]);
        if ((!$user->active || $scope->rank($user, $event->scope()) < 1) && !$attendance?->selected) {
            throw new BadRequestHttpException('The user does not belong to this squad or its event lineup.');
        }

        return $user;
    }

    private function attendance(Event $event, User $user): Attendance
    {
        $attendance = $this->em->getRepository(Attendance::class)->findOneBy(['event' => $event, 'user' => $user]);
        if (!$attendance) {
            $attendance = new Attendance();
            $attendance->event = $event;
            $attendance->user = $user;
            $this->em->persist($attendance);
        }

        return $attendance;
    }

    private function list(mixed $value, string $field): array
    {
        if (!is_array($value) || !array_is_list($value) || count($value) > 250) {
            throw new BadRequestHttpException("$field must be a list with no more than 250 entries.");
        }

        return $value;
    }
}
