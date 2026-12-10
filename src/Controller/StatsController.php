<?php

namespace App\Controller;

use App\Domain\{ Input, MatchAnalytics, Resources, Visibility};
use App\Entity\{Attendance, Event, PlayerResult, Squad, Team, User};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;

/** Builds permission-scoped event summaries, player rankings, match history, and individual trends. */
final class StatsController extends AbstractController
{
    #[Route('/api/stats/{scope}/{id}', requirements: ['scope' => 'users|squads|teams', 'id' => '\d+'], methods: ['GET'])]
    public function stats(string $scope, int $id, Request $request, Resources $resources, EntityManagerInterface $em, MatchAnalytics $analytics): JsonResponse
    {
        $subject = $resources->find(Resources::CLASSES[$scope], $id);
        $this->denyAccessUnlessGranted('ver', $subject);
        $params = $request->query->all();
        Input::only($params, ['start', 'end', 'type', 'squadId', 'teamId', 'gameId', 'mode', 'minimumPercent', 'compareUserId']);

        $query = $em->getRepository(Event::class)->createQueryBuilder('r')
            ->leftJoin('r.squad', 'statsSquad')
            ->where("r.status = 'published'");
        Visibility::apply($query, $this->getUser(), 'events');
        Resources::range($query, $params, 'r.startsAt');
        if (isset($params['type'])) {
            $query->andWhere('r.type = :type')->setParameter('type', Input::choice($params['type'], 'type', ['war', 'training', 'other']));
        }
        foreach (['teamId' => 'COALESCE(IDENTITY(r.team), IDENTITY(statsSquad.team))', 'squadId' => 'statsSquad.id'] as $name => $expr) {
            if (isset($params[$name])) {
                $query->andWhere("$expr = :$name")->setParameter($name, Input::queryInt($params[$name], $name, 2147483647));
            }
        }
        if ($subject instanceof Team) {
            $query->andWhere('(statsSquad.team = :subject OR r.team = :subject)')->setParameter('subject', $subject);
        } elseif ($subject instanceof Squad) {
            $query->andWhere('r.squad = :subject')->setParameter('subject', $subject);
        }

        if (isset($params['gameId'])) {
            $query->andWhere('IDENTITY(r.game) = :gameId')->setParameter('gameId', Input::queryInt($params['gameId'], 'gameId', 2147483647));
        }
        $mode = Input::choice($params['mode'] ?? 'all', 'mode', ['official', 'pcw', 'all']);
        if ($mode === 'official') {
            $query->andWhere("(r.matchMode = 'official' OR (r.matchMode IS NULL AND r.type = 'war'))");
        } elseif ($mode === 'pcw') {
            $query->andWhere("r.matchMode = 'pcw'");
        }
        $minimum = Input::queryInt($params['minimumPercent'] ?? '30', 'minimumPercent', 100, 0);
        $comparison = isset($params['compareUserId']) && $subject instanceof User
            ? Input::queryInt($params['compareUserId'], 'compareUserId', 2147483647) : null;

        $eligible = (clone $query)->select('COUNT(r.id)');
        $attendance = (clone $query)->join(Attendance::class, 'a', 'WITH', 'a.event = r')
            ->select("SUM(CASE WHEN a.status IN ('confirmed', 'declined') THEN 1 ELSE 0 END) AS responses", "SUM(CASE WHEN a.status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed")
            ->addSelect("SUM(CASE WHEN a.status = 'declined' THEN 1 ELSE 0 END) AS declined");
        $players = (clone $query)->join(PlayerResult::class, 'p', 'WITH', 'p.event = r')
            ->select('COUNT(p.id) AS appearances', 'SUM(p.frags) AS frags', 'SUM(p.deaths) AS deaths');
        $outcomes = (clone $query)->andWhere('r.roundsWon IS NOT NULL')
            ->select('COUNT(r.id) AS played', 'SUM(CASE WHEN r.roundsWon > r.roundsLost THEN 1 ELSE 0 END) AS wins')
            ->addSelect('SUM(CASE WHEN r.roundsWon < r.roundsLost THEN 1 ELSE 0 END) AS losses')
            ->addSelect('SUM(CASE WHEN r.roundsWon = r.roundsLost THEN 1 ELSE 0 END) AS draws');

        $participation = (clone $query)->andWhere('r.roundsWon IS NOT NULL')
            ->join(Attendance::class, 'called', 'WITH', 'called.event = r AND called.selected = true')
            ->leftJoin(PlayerResult::class, 'played', 'WITH', 'played.event = r AND played.user = called.user')
            ->select('COUNT(called.id) AS calledSlots', 'COUNT(played.id) AS playedSlots');
        if ($subject instanceof User) {
            $participation->andWhere('called.user = :player')->setParameter('player', $subject);
            $attendance->andWhere('a.user = :player')->setParameter('player', $subject);
            $players->andWhere('p.user = :player')->setParameter('player', $subject);
            $outcomes->join(PlayerResult::class, 'p', 'WITH', 'p.event = r AND p.user = :player')->setParameter('player', $subject);
            $eligible->andWhere('EXISTS (SELECT a2.id FROM '.Attendance::class.' a2 WHERE a2.event = r AND a2.user = :player AND a2.selected = true)')
                ->setParameter('player', $subject);
        }
        $summary = array_map('intval', $outcomes->getQuery()->getSingleResult()
            + $attendance->getQuery()->getSingleResult() + $players->getQuery()->getSingleResult()
            + $participation->getQuery()->getSingleResult());
        $summary['eligibleEvents'] = (int) $eligible->getQuery()->getSingleScalarResult();
        $summary['confirmationRatio'] = $summary['responses'] ? $summary['confirmed'] / $summary['responses'] : null;
        $summary['participationRatio'] = $summary['calledSlots'] ? $summary['playedSlots'] / $summary['calledSlots'] : null;
        $summary['winRatio'] = $summary['played'] ? $summary['wins'] / $summary['played'] : null;
        $summary['fragDeathRatio'] = $summary['deaths'] ? $summary['frags'] / $summary['deaths'] : null;
        $summary['fragDifference'] = $summary['frags'] - $summary['deaths'];

        $detail = $analytics->calculate($query, $subject instanceof User ? $subject->id : null, $comparison, $minimum);

        return $this->json(['scope' => $scope, 'id' => $id] + $detail + $summary);
    }
}
