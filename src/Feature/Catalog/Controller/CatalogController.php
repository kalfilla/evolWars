<?php

namespace App\Feature\Catalog\Controller;

use App\Feature\Catalog\Application\Catalog;
use App\Core\Api\Input;
use App\Feature\Catalog\Entity\CatalogEntry;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\HttpKernel\Exception\{BadRequestHttpException, ConflictHttpException, NotFoundHttpException};
use Symfony\Component\Routing\Attribute\Route;

/** Serves the game's maps, servers, priorities, and other master catalog values. */
final class CatalogController extends AbstractController
{
    /** Filter the shared catalogs for dependent profile and event selectors. */
    #[Route('/api/catalog', methods: ['GET'])]
    public function list(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $criteria = [];
        if ($request->query->has('kind')) {
            $criteria['kind'] = Input::choice($request->query->get('kind'), 'kind', Catalog::KINDS);
        }
        if ($request->query->has('parentId')) {
            $parentId = Input::queryInt($request->query->get('parentId'), 'parentId', 2147483647, 1);
            $criteria['parent'] = $em->find(CatalogEntry::class, $parentId) ?? throw new NotFoundHttpException();
        }
        return $this->json(array_map($this->row(...), $em->getRepository(CatalogEntry::class)->findBy($criteria, ['name' => 'ASC'])));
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
                    $tables = $entry->kind === 'game' ? ['ew_group_teams'] : ['ew_group_teams', 'ew_group_squads'];
                    foreach ($tables as $table) {
                        if ($em->getConnection()->fetchOne("SELECT COUNT(*) FROM $table WHERE {$column}::jsonb @> CAST(? AS jsonb)", [json_encode([$id])])) {
                            throw new ConflictHttpException('This entry is assigned to a team or squad.');
                        }
                    }
                }
                $em->remove($entry);
                $em->flush();
                return new Response(null, 204);
            }
            $this->apply($entry, Input::body($request), $catalog, $em, $id);
            $em->persist($entry);
            $em->flush();
            return $this->json($this->row($entry), $id === null ? 201 : 200);
        });
    }

    #[Route('/api/catalog/batch', methods: ['POST'])]
    public function batch(Request $request, EntityManagerInterface $em, Catalog $catalog): JsonResponse
    {
        if ($this->getUser()->globalRole !== 'superadmin') {
            throw $this->createAccessDeniedException();
        }
        $data = Input::body($request);
        Input::only($data, ['entries']);
        $entries = $data['entries'] ?? null;
        if (!is_array($entries) || !array_is_list($entries) || !$entries || count($entries) > 100) {
            throw new BadRequestHttpException('Provide between 1 and 100 catalog entries.');
        }

        return $em->wrapInTransaction(function () use ($em, $catalog, $entries): JsonResponse {
            $created = [];
            $keys = [];
            foreach ($entries as $data) {
                if (!is_array($data) || array_is_list($data)) {
                    throw new BadRequestHttpException('Each catalog entry must be an object.');
                }
                $entry = new CatalogEntry();
                $this->apply($entry, $data, $catalog, $em, null);
                $key = serialize([$entry->kind, $entry->parent?->id, $entry->name]);
                if (isset($keys[$key])) {
                    throw new ConflictHttpException('An entry with this name appears more than once in the batch.');
                }
                $keys[$key] = true;
                $em->persist($entry);
                $created[] = $entry;
            }
            $em->flush();
            return $this->json(array_map($this->row(...), $created), 201);
        });
    }

    private function apply(CatalogEntry $entry, array $data, Catalog $catalog, EntityManagerInterface $em, ?int $id): void
    {
        Input::only($data, ['kind', 'name', 'code', 'parentId']);
        $kind = $id === null ? Input::choice($data['kind'] ?? null, 'kind', Catalog::KINDS) : $entry->kind;
        $parentKind = match ($kind) {
            'game', 'event-type' => 'game-type', 'map' => 'game', 'province' => 'country', 'locality' => 'province', default => null,
        };
        $parent = $parentKind ? $catalog->entry($data['parentId'] ?? $entry->parent?->id, $parentKind) : null;
        if ($kind === 'map' && $parent->parent?->code !== 'shooter') {
            throw new BadRequestHttpException('Maps can only be assigned to Shooter games.');
        }
        $parentChanged = $id !== null && $entry->parent !== $parent;
        if ($parentChanged) {
            $this->assertParentChangeIsSafe($entry, $parent, $em);
        }
        $entry->kind = $kind;
        $entry->parent = $parent;
        $entry->name = Input::text(array_key_exists('name', $data) ? $data['name'] : ($id === null ? null : $entry->name), 'name', 160);
        $code = array_key_exists('code', $data) ? $data['code'] : $entry->code;
        $entry->code = match ($kind) {
            'event-type' => Input::choice($code, 'code', ['war', 'training', 'other']),
            'game' => Input::text($code, 'code', 80, 0),
            'game-type', 'priority' => strtolower(Input::text($code, 'code', 80, 0)),
            default => Input::text($code ?? '', 'code', 80, 0),
        };
        if ($kind === 'game-type' && $entry->code === '' || $kind === 'game' && $entry->code === '' || $kind === 'priority' && !in_array($entry->code, ['0', '1', '2'], true)) {
            throw new BadRequestHttpException('Enter a valid code for this catalog entry.');
        }
        $duplicate = $em->getRepository(CatalogEntry::class)->findOneBy(['name' => $entry->name, 'kind' => $kind, 'parent' => $parent]);
        if ($duplicate !== null && $duplicate->id !== $id) {
            throw new ConflictHttpException('An entry with this name already exists.');
        }
    }

    private function assertParentChangeIsSafe(CatalogEntry $entry, ?CatalogEntry $parent, EntityManagerInterface $em): void
    {
        if ($entry->kind === 'game' && $em->getRepository(\App\Feature\Events\Entity\Event::class)->count(['game' => $entry])) {
            throw new ConflictHttpException('A game used by existing events cannot change its game type.');
        }
        if ($entry->kind === 'map' && $em->getRepository(\App\Feature\Events\Entity\Event::class)->count(['gameMap' => $entry])) {
            throw new ConflictHttpException('A map used by existing events cannot change its game.');
        }
        if ($entry->kind === 'event-type' && $em->getRepository(\App\Feature\Events\Entity\Event::class)->count(['eventType' => $entry])) {
            throw new ConflictHttpException('An event type used by existing events cannot change its game type.');
        }
        if ($parent !== null && $entry->kind === 'map' && $parent->parent?->code !== 'shooter') {
            throw new BadRequestHttpException('Maps can only be assigned to Shooter games.');
        }
    }

    private function row(CatalogEntry $entry): array
    {
        return ['id' => $entry->id, 'kind' => $entry->kind, 'name' => $entry->name, 'code' => $entry->code, 'parentId' => $entry->parent?->id];
    }
}
