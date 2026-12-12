<?php

namespace App\Feature\Teams\Controller;

use App\Core\Api\Input;
use App\Core\Api\Representation;
use App\Core\Api\Resources;
use App\Feature\Events\Application\EventScopes;
use App\Feature\Teams\Entity\Membership;
use App\Feature\Teams\Entity\Squad;
use App\Feature\Teams\Entity\Team;
use App\Core\Security\ScopeVoter;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;

/** Handles reversible Team and Squad conversion requests. */
final class TeamConversionController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private Resources $resources) {}

    #[Route('/api/teams/{id}/convert-to-squad', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function demote(int $id, Request $request): JsonResponse
    {
        $source = $this->resources->find(Team::class, $id);
        $this->denyAccessUnlessGranted('poseer', $source);
        $data = Input::body($request);
        Input::only($data, ['name', 'teamId', 'squadId']);
        if (array_key_exists('squadId', $data)) {
            throw new ConflictHttpException('Conversion requires a new squad.');
        }
        $targetId = Input::number($data['teamId'] ?? $id, 'teamId', min: 1);
        $target = $targetId === $id ? $source : $this->resources->find(Team::class, $targetId);
        $this->denyAccessUnlessGranted('poseer', $target);

        return $this->em->wrapInTransaction(function () use ($source, $target, $data): JsonResponse {
            $teams = [$source->id => $source, $target->id => $target];
            ksort($teams);
            foreach ($teams as $team) {
                $this->em->refresh($team, LockMode::PESSIMISTIC_WRITE);
                $this->denyAccessUnlessGranted('poseer', $team);
            }

            $squads = $this->em->getRepository(Squad::class);
            $members = $this->em->getRepository(Membership::class);
            if ($squads->count(['team' => $source])) {
                throw new ConflictHttpException('Only a standalone team can be converted.');
            }
            if ($source !== $target && (EventScopes::hasEvents($this->em, $target)
                || $members->count(['team' => $target, 'role' => 'war-arranger']))) {
                throw new ConflictHttpException('Convert the destination team history and permissions into a squad first.');
            }
            $squad = new Squad();
            $squad->name = Input::text($data['name'] ?? $source->name, 'name', 100);
            if ($squads->findOneBy(['name' => $squad->name])) {
                throw new ConflictHttpException('A squad with this name already exists.');
            }
            $squad->team = $target;
            if ($source !== $target) {
                $target->gameIds = array_values(array_unique([...$target->gameIds, ...$source->gameIds]));
                $squad->serverIds = $source->serverIds;
                $squad->defaultServerId = $source->defaultServerId;
            }
            $this->em->persist($squad);
            $this->em->flush();
            foreach ($members->findBy(['team' => $source]) as $membership) {
                if ($source === $target && $membership->state === 'active' && in_array($membership->role, ['admin', 'owner'], true)) {
                    $membership = clone $membership;
                    $membership->id = null;
                }
                $membership->team = null;
                $membership->squad = $squad;
                $this->em->persist($membership);
            }
            $this->em->getConnection()->executeStatement(
                'INSERT INTO ew_event_squad_scope (event_id, squad_id)
                    SELECT event_id, ? FROM ew_event_team_scope WHERE team_id = ? ON CONFLICT DO NOTHING',
                [$squad->id, $source->id],
            );
            $this->em->getConnection()->executeStatement(
                'DELETE FROM ew_event_team_scope WHERE team_id = ?',
                [$source->id],
            );
            $this->em->flush();
            if ($source !== $target) {
                $this->em->getConnection()->executeStatement('UPDATE ew_announcement_notices SET team_id = ? WHERE team_id = ?', [$target->id, $source->id]);
                $connection = $this->em->getConnection();
                $connection->executeStatement(
                    'INSERT INTO ew_announcement_team_audience (announcement_id, team_id)
                    SELECT announcement_id, ? FROM ew_announcement_team_audience WHERE team_id = ? ON CONFLICT DO NOTHING',
                    [$target->id, $source->id],
                );
                $connection->executeStatement('DELETE FROM ew_announcement_team_audience WHERE team_id = ?', [$source->id]);
                $this->em->remove($source);
            }
            return $this->json(Representation::of($squad), 201);
        });
    }

    #[Route('/api/squads/{id}/convert-to-team', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function promote(int $id, Request $request): JsonResponse
    {
        $squad = $this->resources->find(Squad::class, $id);
        $this->denyAccessUnlessGranted('poseer', $squad);
        $data = Input::body($request);
        Input::only($data, ['name']);
        $name = Input::text($data['name'] ?? $squad->name, 'name', 100);

        return $this->em->wrapInTransaction(function () use ($squad, $name): JsonResponse {
            $parent = $squad->team;
            $this->em->refresh($parent, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($squad, LockMode::PESSIMISTIC_WRITE);
            $this->denyAccessUnlessGranted('poseer', $squad);
            $members = $this->em->getRepository(Membership::class);
            $team = $this->em->getRepository(Team::class)->findOneBy(['name' => $name]);
            $parentMembers = $members->findBy(['team' => $parent]);
            $inherited = array_filter($parentMembers, static fn (Membership $membership): bool =>
                $membership->state === 'active' && in_array($membership->role, ['admin', 'owner'], true));
            if ($team) {
                if ($team !== $parent || count($parentMembers) !== count($inherited)
                    || $this->em->getRepository(Squad::class)->count(['team' => $parent]) !== 1) {
                    throw new ConflictHttpException('A team with this name already exists. Choose a different name for the new team.');
                }
            } else {
                $team = new Team();
                $team->name = $name;
                $this->em->persist($team);
            }

            $team->gameIds = $parent->gameIds;
            $team->serverIds = array_values(array_unique([...$parent->serverIds, ...$squad->serverIds]));
            $team->defaultServerId = $squad->defaultServerId ?? $parent->defaultServerId;
            $transferred = [];
            if ($team === $parent) {
                foreach ($inherited as $membership) {
                    $transferred[$membership->user->id] = $membership;
                }
            }
            foreach ($members->findBy(['squad' => $squad]) as $membership) {
                // Team scope has no war-arranger role, so retain its management capability as admin.
                if ($membership->role === 'war-arranger') {
                    $membership->role = 'admin';
                }
                $existing = $transferred[$membership->user->id] ?? null;
                if ($existing) {
                    if ($membership->state === 'active' && ScopeVoter::RANK[$membership->role] > ScopeVoter::RANK[$existing->role]) {
                        $existing->role = $membership->role;
                    }
                    $this->em->remove($membership);
                    continue;
                }
                $membership->squad = null;
                $membership->team = $team;
                $transferred[$membership->user->id] = $membership;
            }
            if ($team !== $parent) {
                foreach ($inherited as $membership) {
                    $effective = $transferred[$membership->user->id] ?? new Membership();
                    if ($effective->state !== 'active' || ScopeVoter::RANK[$effective->role] < ScopeVoter::RANK[$membership->role]) {
                        $effective->role = $membership->role;
                        $effective->state = 'active';
                    }
                    $effective->team = $team;
                    $effective->user = $membership->user;
                    $this->em->persist($effective);
                }
            }
            $this->em->flush();
            $this->em->getConnection()->executeStatement(
                'INSERT INTO ew_event_team_scope (event_id, team_id)
                    SELECT event_id, ? FROM ew_event_squad_scope WHERE squad_id = ? ON CONFLICT DO NOTHING',
                [$team->id, $squad->id],
            );
            $this->em->getConnection()->executeStatement(
                'DELETE FROM ew_event_squad_scope WHERE squad_id = ?',
                [$squad->id],
            );
            $connection = $this->em->getConnection();
            $connection->executeStatement(
                'UPDATE ew_announcement_notices SET team_id = ?, squad_id = NULL WHERE squad_id = ?',
                [$team->id, $squad->id],
            );
            $connection->executeStatement(
                'INSERT INTO ew_announcement_team_audience (announcement_id, team_id)
                SELECT announcement_id, ? FROM ew_announcement_squad_audience WHERE squad_id = ? ON CONFLICT DO NOTHING',
                [$team->id, $squad->id],
            );
            $connection->executeStatement('DELETE FROM ew_announcement_squad_audience WHERE squad_id = ?', [$squad->id]);
            $this->em->remove($squad);

            return $this->json(Representation::of($team) + ['standalone' => true], 201);
        });
    }
}
