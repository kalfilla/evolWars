<?php

declare(strict_types=1);

namespace App\Feature\Events\Controller;

use App\Core\Api\Input;
use App\Core\Api\ResourcePresenter;
use App\Core\Api\Resources;
use App\Core\DateTime\Dates;
use App\Feature\Events\Application\SaveEvent;
use App\Feature\Events\Entity\Event;
use App\Feature\Teams\Entity\Squad;
use App\Feature\Teams\Entity\Team;
use App\Feature\Users\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;

/** Creates shared or independent events atomically and edits existing schedules. */
final class EventWriteController extends AbstractController
{
    public function __construct(
        private readonly Resources $resources,
        private readonly EntityManagerInterface $em,
        private readonly ResourcePresenter $presenter,
        private readonly SaveEvent $writer,
    ) {}

    #[Route('/api/events', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = Input::body($request);
        $separate = Input::boolean($data['separateByScope'] ?? false, 'separateByScope');
        $teamIds = $this->scopeIds($data['teamIds'] ?? []);
        $squadIds = $this->scopeIds($data['squadIds'] ?? []);
        unset($data['separateByScope'], $data['teamIds'], $data['squadIds']);
        if (!$teamIds && !$squadIds) {
            throw new BadRequestHttpException('Select at least one event scope.');
        }

        return $this->em->wrapInTransaction(function () use ($data, $teamIds, $squadIds, $separate): JsonResponse {
            $scopes = $this->scopes($teamIds, $squadIds);
            $independent = $separate && count($scopes) > 1;
            $groups = $independent ? array_map(static fn (Team|Squad $scope): array => [$scope], $scopes) : [$scopes];
            $created = [];
            /** @var User $viewer */
            $viewer = $this->getUser();
            foreach ($groups as $group) {
                $event = new Event();
                $event->setScopes($group);
                $occurrences = $this->writer->apply($event, $data, true, $viewer);
                $this->em->persist($event);
                foreach ($occurrences as $occurrence) {
                    $this->em->persist($occurrence);
                }
                $created[] = [$event, $occurrences];
            }
            $this->em->flush();
            $output = array_map(fn (array $entry): array => $this->presenter->present($entry[0], $viewer)
                + ($entry[1] ? ['occurrenceIds' => [$entry[0]->id, ...array_column($entry[1], 'id')]] : []), $created);

            return $independent ? $this->json(['events' => $output], 201)
                : $this->json($output[0], 201, ['Location' => '/api/events/'.$output[0]['id']]);
        });
    }

    #[Route('/api/events/{id}', requirements: ['id' => '\d+'], methods: ['PATCH', 'PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $event = $this->resources->find(Event::class, $id);
        $data = Input::body($request);

        return $this->em->wrapInTransaction(function () use ($event, $data): JsonResponse {
            $this->em->refresh($event, LockMode::PESSIMISTIC_WRITE);
            $this->denyAccessUnlessGranted('organizar', $event);
            /** @var User $viewer */
            $viewer = $this->getUser();
            if ($event->endsAt <= Dates::now() && !$this->isGranted('poseer', $event)) {
                throw $this->createAccessDeniedException('Past events require ownership of their scopes.');
            }
            $this->writer->apply($event, $data, false, $viewer);

            return $this->json($this->presenter->present($event, $viewer));
        });
    }

    private function scopeIds(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value) || count($value) > 100) {
            throw new BadRequestHttpException('Choose a valid scope list.');
        }
        $ids = array_unique(array_map(static fn (mixed $id): int => Input::number($id, 'scope ID', min: 1), $value));
        sort($ids, SORT_NUMERIC);

        return $ids;
    }

    private function scopes(array $teamIds, array $squadIds): array
    {
        $scopes = [];
        foreach ([Team::class => $teamIds, Squad::class => $squadIds] as $class => $ids) {
            foreach ($ids as $id) {
                $scope = $this->resources->find($class, $id);
                $this->em->refresh($scope, LockMode::PESSIMISTIC_WRITE);
                $this->denyAccessUnlessGranted('organizar', $scope);
                if ($scope instanceof Team && $this->em->getRepository(Squad::class)->count(['team' => $scope])) {
                    throw new ConflictHttpException('This Team organizes events through Squads.');
                }
                $scopes[] = $scope;
            }
        }

        return $scopes;
    }
}
