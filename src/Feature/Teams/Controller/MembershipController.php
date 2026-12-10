<?php

namespace App\Feature\Teams\Controller;

use App\Core\Api\Input;
use App\Core\Api\Pagination;
use App\Core\Api\Resources;
use App\Feature\Teams\Entity\Membership;
use App\Feature\Teams\Entity\Squad;
use App\Feature\Teams\Entity\Team;
use App\Feature\Users\Entity\User;
use App\Core\Security\ScopeVoter;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\HttpKernel\Exception\{BadRequestHttpException, ConflictHttpException, NotFoundHttpException};
use Symfony\Component\Routing\Attribute\Route;

/** Handles membership invitations, role changes, and scoped membership listings. */
final class MembershipController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private Resources $resources) {}

    #[Route('/api/{scope}/{id}/memberships', requirements: ['scope' => 'teams|squads', 'id' => '\d+'], methods: ['GET'])]
    public function list(string $scope, int $id, Request $request): JsonResponse
    {
        $group = $this->group($scope, $id);
        $this->denyAccessUnlessGranted('ver', $group);
        $filter = $this->filter($group);
        if (!$this->isGranted('gestionar', $group)) {
            $filter['state'] = 'active';
        }
        $params = $request->query->all();
        Input::only($params, ['state', 'role', 'page', 'limit', 'order']);
        if (isset($params['state'])) {
            $state = Input::choice($params['state'], 'state', ['active', 'invited']);
            if ($state === 'invited') {
                $this->denyAccessUnlessGranted('gestionar', $group);
            }
            $filter['state'] = $state;
        }
        if (isset($params['role'])) {
            $filter['role'] = Input::choice($params['role'], 'role', array_keys(ScopeVoter::RANK));
        }
        $page = Input::queryInt($params['page'] ?? '1', 'page', 1000000);
        $limit = Pagination::limit($params['limit'] ?? null);
        $order = Input::choice($params['order'] ?? 'asc', 'order', ['asc', 'desc']);
        $repository = $this->em->getRepository(Membership::class);
        $items = $repository->findBy($filter, ['id' => $order], $limit, ($page - 1) * $limit);

        return $this->json([
            'items' => array_map($this->row(...), $items),
            'total' => $repository->count($filter), 'page' => $page, 'limit' => $limit,
            'pages' => Pagination::pages($repository->count($filter), $limit),
        ]);
    }

    #[Route('/api/{scope}/{id}/memberships/{userId}', requirements: ['scope' => 'teams|squads', 'id' => '\d+', 'userId' => '\d+'], methods: ['PUT', 'PATCH', 'DELETE'])]
    public function change(string $scope, int $id, int $userId, Request $request): Response
    {
        $group = $this->group($scope, $id);
        $user = $this->resources->find(User::class, $userId);
        $delete = $request->isMethod('DELETE');
        $partial = $request->isMethod('PATCH');
        if (!$delete || $user !== $this->getUser()) {
            $this->denyAccessUnlessGranted('gestionar', $group);
        }

        return $this->em->wrapInTransaction(function () use ($group, $user, $request, $delete, $partial): Response {
            $this->em->lock($group, LockMode::PESSIMISTIC_WRITE);
            $filter = $this->filter($group) + ['user' => $user];
            $membership = $this->em->getRepository(Membership::class)->findOneBy($filter);
            if ($membership && !$this->isGranted('poseer', $group)
                && ScopeVoter::RANK[$membership->role] >= ScopeVoter::RANK['admin']
                && (!$delete || $user !== $this->getUser())) {
                $this->denyAccessUnlessGranted('poseer', $group);
            }
            if ($delete) {
                if ($membership) {
                    $this->em->remove($membership);
                }
                return new Response(null, 204);
            }
            if (!$user->active) {
                throw new ConflictHttpException('An inactive account cannot be added.');
            }

            if ($partial && !$membership) {
                throw new NotFoundHttpException();
            }
            $data = Input::body($request);
            Input::only($data, ['role', 'invite']);
            $role = Input::choice(array_key_exists('role', $data) ? $data['role'] : ($partial ? $membership->role : null), 'role', array_keys(ScopeVoter::RANK));
            $invite = Input::boolean($data['invite'] ?? ($partial && $membership->state === 'invited'), 'invite');
            if ($invite && $membership?->state === 'active') {
                throw new ConflictHttpException('The user already belongs to this group.');
            }
            if ($role === 'war-arranger' && $group instanceof Team) {
                throw new BadRequestHttpException('war-arranger can only be assigned to a squad.');
            }
            if (ScopeVoter::RANK[$role] >= ScopeVoter::RANK['admin']) {
                $this->denyAccessUnlessGranted('poseer', $group);
            }
            if (!$membership) {
                $membership = new Membership();
                $membership->user = $user;
                $membership->team = $group instanceof Team ? $group : null;
                $membership->squad = $group instanceof Squad ? $group : null;
            }
            $membership->role = $role;
            $membership->state = $invite ? 'invited' : 'active';
            $this->em->persist($membership);
            $this->em->flush();

            return $this->json($this->row($membership));
        });
    }

    #[Route('/api/{scope}/{id}/invitation', requirements: ['scope' => 'teams|squads', 'id' => '\d+'], methods: ['POST'])]
    public function invitation(string $scope, int $id, Request $request): Response
    {
        $group = $this->group($scope, $id);
        $data = Input::body($request);
        Input::only($data, ['decision']);
        $decision = Input::choice($data['decision'] ?? null, 'decision', ['accepted', 'declined']);
        return $this->em->wrapInTransaction(function () use ($group, $decision): Response {
            $this->em->lock($group, LockMode::PESSIMISTIC_WRITE);
            $invitation = $this->em->getRepository(Membership::class)->findOneBy(
                $this->filter($group) + ['user' => $this->getUser(), 'state' => 'invited']
            ) ?? throw new NotFoundHttpException();
            if ($decision === 'declined') {
                $this->em->remove($invitation);
                return new Response(null, 204);
            }
            $invitation->state = 'active';

            return $this->json($this->row($invitation));
        });
    }

    #[Route('/api/invitations', methods: ['GET'])]
    public function invitations(Request $request): JsonResponse
    {
        $params = $request->query->all();
        Input::only($params, ['page', 'limit']);
        $page = Input::queryInt($params['page'] ?? '1', 'page', 1000000);
        $limit = Pagination::limit($params['limit'] ?? null);
        $filter = ['user' => $this->getUser(), 'state' => 'invited'];
        $repository = $this->em->getRepository(Membership::class);
        return $this->json([
            'items' => array_map($this->row(...), $repository->findBy($filter, ['id' => 'DESC'], $limit, ($page - 1) * $limit)),
            'total' => $repository->count($filter), 'page' => $page, 'limit' => $limit,
            'pages' => Pagination::pages($repository->count($filter), $limit),
        ]);
    }

    private function group(string $scope, int $id): Team|Squad
    {
        return $this->resources->find($scope === 'teams' ? Team::class : Squad::class, $id);
    }

    private function filter(Team|Squad $group): array
    {
        return [$group instanceof Team ? 'team' : 'squad' => $group];
    }

    private function row(Membership $membership): array
    {
        return [
            'id' => $membership->id, 'userId' => $membership->user->id, 'username' => $membership->user->username,
            'displayName' => $membership->user->displayName,
            'teamId' => $membership->team?->id, 'squadId' => $membership->squad?->id,
            'role' => $membership->role, 'state' => $membership->state,
        ];
    }
}
