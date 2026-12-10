<?php

declare(strict_types=1);

namespace App\Feature\Events\Controller;

use App\Core\Api\ResourcePresenter;
use App\Core\Api\Resources;
use App\Feature\Calendar\Application\OpenSeries;
use App\Feature\Users\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** Lists visible events and expands recurring series for the requested calendar range. */
final class EventCollectionController extends AbstractController
{
    public function __construct(
        private Resources $resources,
        private ResourcePresenter $presenter,
        private OpenSeries $series,
    ) {}

    /** GET /api/events returns a paginated, permission-scoped event collection. */
    #[Route('/api/events', methods: ['GET'])]
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $viewer */
        $viewer = $this->getUser();
        $this->series->expand($viewer, $request->query->all());

        $page = $this->resources->list('events', $request, $viewer);
        $page['items'] = array_map(
            fn (object $event): array => $this->presenter->present($event, $viewer),
            $page['items'],
        );

        return $this->json($page);
    }
}
