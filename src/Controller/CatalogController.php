<?php

namespace App\Controller;

use App\Domain\{Catalog, Input};
use App\Entity\CatalogEntry;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\HttpKernel\Exception\{BadRequestHttpException, ConflictHttpException, NotFoundHttpException};
use Symfony\Component\Routing\Attribute\Route;

final class CatalogController extends AbstractController
{
    #[Route('/api/catalog', methods: ['GET'])]
    public function list(EntityManagerInterface $em): JsonResponse
    {
        return $this->json(array_map($this->row(...), $em->getRepository(CatalogEntry::class)->findBy([], ['name' => 'ASC'])));
    }

    #[Route('/api/catalog', methods: ['POST'])]
    #[Route('/api/catalog/{id}', requirements: ['id' => '\d+'], methods: ['PATCH', 'DELETE'])]
    public function save(Request $request, EntityManagerInterface $em, Catalog $catalog, ?int $id = null): Response
    {
        if ($this->getUser()->globalRole !== 'superadmin') {
            throw $this->createAccessDeniedException();
        }
        return $em->wrapInTransaction(function () use ($request, $em, $catalog, $id): Response {
            $entry = $id === null ? new CatalogEntry() : ($em->find(CatalogEntry::class, $id) ?? throw new NotFoundHttpException());
            if ($id !== null) {
                $em->refresh($entry, LockMode::PESSIMISTIC_WRITE);
            }
            if ($request->isMethod('DELETE')) {
                if (in_array($entry->kind, ['game', 'server'], true)) {
                    $column = $entry->kind === 'game' ? 'game_ids' : 'server_ids';
                    $tables = $entry->kind === 'game' ? ['teams'] : ['teams', 'squads'];
                    foreach ($tables as $table) {
                        if ($em->getConnection()->fetchOne("SELECT COUNT(*) FROM $table WHERE {$column}::jsonb @> CAST(? AS jsonb)", [json_encode([$id])])) {
                            throw new ConflictHttpException('El valor está asignado a un team o squad.');
                        }
                    }
                }
                $em->remove($entry);
                $em->flush();
                return new Response(null, 204);
            }
            $data = Input::body($request);
            Input::only($data, ['kind', 'name', 'code', 'parentId']);
            $kind = $id === null ? Input::choice($data['kind'] ?? null, 'kind', Catalog::KINDS) : $entry->kind;
            $parentKind = match ($kind) {
                'game', 'event-type' => 'game-type', 'map' => 'game', default => null,
            };
            $parent = $parentKind ? $catalog->entry($data['parentId'] ?? $entry->parent?->id, $parentKind) : null;
            if ($kind === 'map' && $parent->parent?->code !== 'shooter') {
                throw new BadRequestHttpException('Los mapas se asignan a juegos de tipo Shooter.');
            }
            if ($id !== null && $entry->parent !== $parent) {
                throw new BadRequestHttpException('Crea un valor nuevo para cambiar el maestro relacionado.');
            }
            $entry->kind = $kind;
            $entry->parent = $parent;
            $entry->name = Input::text($data['name'] ?? ($id === null ? null : $entry->name), 'name', 160);
            $code = $data['code'] ?? $entry->code;
            $entry->code = match ($kind) {
                'event-type' => Input::choice($code, 'code', ['war', 'training', 'other']),
                'game' => Input::text($code, 'code', 80),
                'game-type' => $id === null ? strtolower(Input::text($code, 'code', 80)) : $entry->code,
                default => '',
            };
            if ($em->getRepository(CatalogEntry::class)->findOneBy(['name' => $entry->name, 'kind' => $kind, 'parent' => $parent])?->id !== $id) {
                throw new ConflictHttpException('Ya existe un valor con ese nombre.');
            }
            $em->persist($entry);
            $em->flush();
            return $this->json($this->row($entry), $id === null ? 201 : 200);
        });
    }

    private function row(CatalogEntry $entry): array
    {
        return ['id' => $entry->id, 'kind' => $entry->kind, 'name' => $entry->name, 'code' => $entry->code, 'parentId' => $entry->parent?->id];
    }
}
