<?php

declare(strict_types=1);

namespace App\Feature\Events\Controller;

use App\Core\Api\Input;
use App\Feature\Catalog\Application\Catalog;
use App\Feature\Events\Application\GameFields;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** Exposes the current schema for a game while retaining the schema saved on existing events. */
final class GameFieldsController extends AbstractController
{
    #[Route('/api/games/{id}/event-fields', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, Catalog $catalog): JsonResponse
    {
        return $this->json(['fields' => $catalog->entry($id, 'game')->eventFields]);
    }

    #[Route('/api/games/{id}/event-fields', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function update(int $id, Request $request, Catalog $catalog, GameFields $fields, EntityManagerInterface $em): JsonResponse
    {
        if ('superadmin' !== $this->getUser()?->globalRole) {
            throw $this->createAccessDeniedException();
        }
        $body = Input::body($request);
        Input::only($body, ['fields']);
        $definitions = $fields->definitions($body['fields'] ?? null);

        return $em->wrapInTransaction(function () use ($id, $catalog, $em, $definitions): JsonResponse {
            $game = $catalog->entry($id, 'game');
            $em->refresh($game, LockMode::PESSIMISTIC_WRITE);
            $game->eventFields = $definitions;

            return $this->json(['fields' => $definitions]);
        });
    }
}
