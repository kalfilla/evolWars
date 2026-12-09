<?php

namespace App\Controller;

use App\Domain\{Dates, Input, Representation, Resources};
use App\Entity\{Attendance, Event, PlayerResult, User};
use App\Security\ScopeVoter;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\HttpKernel\Exception\{BadRequestHttpException, ConflictHttpException};
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/events/{id}', requirements: ['id' => '\d+'])]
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
        $status = Input::choice($data['status'] ?? null, 'status', ['confirmed', 'declined', 'tentative']);
        return $this->em->wrapInTransaction(function () use ($event, $status): JsonResponse {
            $this->em->refresh($event, LockMode::PESSIMISTIC_WRITE);
            if ($event->status !== 'published' || $event->startsAt <= Dates::now()) {
                throw new ConflictHttpException('Solo se puede responder a eventos publicados que aún no han comenzado.');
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
        $limit = Input::queryInt($params['limit'] ?? '25', 'limit', 100);
        $filter = ['event' => $event];
        if (isset($params['status'])) {
            $filter['status'] = Input::choice($params['status'], 'status', ['confirmed', 'declined', 'tentative']);
        }
        $repository = $this->em->getRepository(Attendance::class);
        $rows = $repository->findBy($filter, ['id' => 'ASC'], $limit, ($page - 1) * $limit);

        return $this->json([
            'items' => array_map(static fn (Attendance $row) => [
                'userId' => $row->user->id, 'status' => $row->status, 'selected' => $row->selected,
                'updatedAt' => Representation::date($row->updatedAt),
            ], $rows),
            'total' => $repository->count($filter), 'page' => $page, 'limit' => $limit,
        ]);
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
                        throw new ConflictHttpException('No se puede publicar un encuentro cancelado o con resultado.');
                    }
                    continue;
                }
                $target->status = 'published';
                $target->updatedAt = Dates::now();
                ++$target->revision;
                if ($lineup !== null) {
                    $this->selectLineup($target, $lineup, $scope);
                }
            }

            return $this->json(Representation::of($event));
        });
    }

    #[Route('/result', methods: ['PUT'])]
    public function result(int $id, Request $request, ScopeVoter $scope): JsonResponse
    {
        $event = $this->resources->find(Event::class, $id);
        $this->denyAccessUnlessGranted('organizar', $event);
        $data = Input::body($request);
        Input::only($data, ['roundsWon', 'roundsLost', 'players']);
        $won = Input::number($data['roundsWon'] ?? null, 'roundsWon', 1000);
        $lost = Input::number($data['roundsLost'] ?? null, 'roundsLost', 1000);
        $players = $this->list($data['players'] ?? [], 'players');
        return $this->em->wrapInTransaction(function () use ($event, $scope, $won, $lost, $players): JsonResponse {
            $this->em->refresh($event, LockMode::PESSIMISTIC_WRITE);
            if ($event->type !== 'war' || $event->status !== 'published' || $event->endsAt > Dates::now()) {
                throw new ConflictHttpException('El resultado requiere una war publicada y finalizada.');
            }
            $event->roundsWon = $won;
            $event->roundsLost = $lost;
            $event->updatedAt = Dates::now();
            ++$event->revision;
            $existing = [];
            foreach ($this->em->getRepository(PlayerResult::class)->findBy(['event' => $event]) as $row) {
                $existing[$row->user->id] = $row;
            }
            $result = [];
            foreach ($players as $input) {
                if (!is_array($input) || array_is_list($input)) {
                    throw new BadRequestHttpException('Cada jugador debe ser un objeto.');
                }
                Input::only($input, ['userId', 'frags', 'deaths', 'firstFrags', 'secondFrags', 'firstDeaths', 'secondDeaths']);
                $userId = Input::number($input['userId'] ?? null, 'userId', min: 1);
                if (isset($result[$userId])) {
                    throw new BadRequestHttpException('Un jugador no puede aparecer más de una vez.');
                }
                $row = $existing[$userId] ?? new PlayerResult();
                $row->event = $event;
                $row->user = $existing[$userId]->user ?? $this->participant($event, $userId, $scope);
                foreach (['frags', 'deaths', 'firstFrags', 'secondFrags', 'firstDeaths', 'secondDeaths'] as $field) {
                    $row->$field = isset($input[$field]) || in_array($field, ['frags', 'deaths'], true)
                        ? Input::number($input[$field] ?? null, $field, 100000) : null;
                }
                $this->em->persist($row);
                $result[$userId] = $this->player($row);
            }
            foreach (array_diff_key($existing, $result) as $row) {
                $this->em->remove($row);
            }

            return $this->json(['roundsWon' => $won, 'roundsLost' => $lost, 'players' => array_values($result)]);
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
        return $this->json([
            'roundsWon' => $event->roundsWon, 'roundsLost' => $event->roundsLost,
            'players' => array_map($this->player(...), $this->em->getRepository(PlayerResult::class)->findBy(['event' => $event])),
        ]);
    }

    private function player(PlayerResult $row): array
    {
        return [
            'userId' => $row->user->id, 'frags' => $row->frags, 'deaths' => $row->deaths,
            'firstFrags' => $row->firstFrags, 'secondFrags' => $row->secondFrags,
            'firstDeaths' => $row->firstDeaths, 'secondDeaths' => $row->secondDeaths,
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
                throw new BadRequestHttpException('La convocatoria contiene jugadores repetidos.');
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
            throw new BadRequestHttpException('La persona no pertenece a la escuadra ni a su convocatoria.');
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
            throw new BadRequestHttpException("$field debe ser una lista de hasta 250 elementos.");
        }

        return $value;
    }
}
