<?php

declare(strict_types=1);

namespace App\Feature\Stats\Application;

use App\Core\Api\Representation;
use App\Core\DateTime\Dates;
use App\Feature\Events\Entity\Attendance;
use App\Feature\Events\Entity\Event;
use App\Feature\Events\Application\GameFields;
use App\Feature\Teams\Entity\Squad;
use App\Feature\Events\Entity\PlayerResult;
use Doctrine\ORM\QueryBuilder;

/** Aggregates permission-scoped finished matches into evolStats summaries and rankings. */
final class MatchAnalytics
{
    /** All inputs originate from the same permission-scoped event query. */
    public function calculate(QueryBuilder $query, ?int $subject, ?int $comparison, int $minimumPercent): array
    {
        $matches = (clone $query)->select('r', 'statGame')->leftJoin('r.game', 'statGame')
            ->andWhere('r.roundsWon IS NOT NULL AND r.roundsLost IS NOT NULL AND r.endsAt <= :finished')
            ->setParameter('finished', Dates::now())->orderBy('r.startsAt', 'ASC')->addOrderBy('r.id', 'ASC')->getQuery()->getResult();
        $ids = array_column($matches, 'id');
        $em = $query->getEntityManager();
        $players = $calls = [];
        foreach (array_chunk($ids, 1000) as $chunk) {
            $rows = $em->createQueryBuilder()->select('p', 'u')->from(PlayerResult::class, 'p')->join('p.user', 'u')
                ->where('p.event IN (:ids)')->setParameter('ids', $chunk)->getQuery()->getResult();
            foreach ($rows as $row) {
                $players[$row->event->id][$row->user->id] = $row;
            }
            $rows = $em->createQueryBuilder()->select('IDENTITY(a.event) AS eventId', 'IDENTITY(a.user) AS userId')
                ->from(Attendance::class, 'a')->where('a.event IN (:ids) AND a.selected = true')->setParameter('ids', $chunk)->getQuery()->getArrayResult();
            foreach ($rows as $row) {
                $calls[$row['eventId']][] = (int) $row['userId'];
            }
        }

        $startingSides = [];
        $comparisonScopes = [];
        if ($subject !== null) {
            foreach ($matches as $match) {
                if (isset($players[$match->id][$subject])) {
                    $comparisonScopes[$this->team($match)?->id] = true;
                }
            }
        }
        $ranking = $mapGroups = $rivals = $combos = $halves = $sides = $trends = $history = $series = $companions = [];
        $outcomes = self::balance();
        $ownMatches = 0;
        foreach ($matches as $match) {
            $rows = $players[$match->id] ?? [];
            $won = $match->roundsWon;
            $lost = $match->roundsLost;
            $rounds = $won + $lost;
            $date = Representation::date($match->startsAt);
            $mvp = $this->mvp($rows);
            $own = $subject === null || isset($rows[$subject]);
            if ($own) {
                ++$ownMatches;
                $this->addOutcome($outcomes, $won, $lost);
                $series[] = ['eventId' => $match->id, 'date' => $date, 'winRatio' => $outcomes['wins'] / $ownMatches,
                    'roundDifference' => $outcomes['roundsWon'] - $outcomes['roundsLost']];
            }
            $rival = $this->rivalKey($match->opponent);
            $map = $this->mapKey($match);
            if ($own && $rival !== '') {
                $rivals[$rival] ??= ['key' => $rival, 'name' => $match->opponent] + self::balance();
                $this->addOutcome($rivals[$rival], $won, $lost);
            }
            if ($own && $map !== '') {
                $mapGroups[$map] ??= ['key' => $map, 'name' => explode('|', $map, 2)[1], 'game' => $match->game?->name, 'players' => []] + self::balance();
                $this->addOutcome($mapGroups[$map], $won, $lost);
            }
            if ($own) {
                $history[] = ['eventId' => $match->id, 'title' => $match->title, 'date' => $date, 'type' => $match->type,
                    'roundsWon' => $won, 'roundsLost' => $lost, 'opponent' => $match->opponent, 'rivalKey' => $rival,
                    'map' => $match->map, 'teamName' => $this->team($match)?->name,
                    'squadName' => ($match->scopes()[0] ?? null) instanceof Squad ? $match->scopes()[0]->name : null, 'mvp' => $mvp?->user->displayName ?: $mvp?->user->username];
            }
            foreach ($calls[$match->id] ?? [] as $id) {
                $ranking[$id] ??= self::player($id, '');
                ++$ranking[$id]['called'];
                $ranking[$id]['attended'] += (int) isset($rows[$id]);
            }
            foreach ($rows as $id => $row) {
                $name = $row->user->displayName ?: $row->user->username;
                $ranking[$id] ??= self::player($id, $name);
                $ranking[$id]['username'] = $name;
                $this->addPlayer($ranking[$id], $row, $rounds, $mvp === $row);
                if ($own && $map !== '') {
                    $mapGroups[$map]['players'][$id] ??= self::player($id, $name);
                    $this->addPlayer($mapGroups[$map]['players'][$id], $row, $rounds, false);
                }
                $sharedScope = isset($comparisonScopes[$this->team($match)?->id]);
                if ($sharedScope && $id !== $subject) {
                    $companions[$id] = ['userId' => $id, 'name' => $name];
                }
                if ($id === $subject || ($id === $comparison && $sharedScope)) {
                    $trends[$id][] = ['eventId' => $match->id, 'date' => $date, 'title' => $match->title, 'roundsWon' => $won,
                        'roundsLost' => $lost, 'frags' => $row->frags, 'deaths' => $row->deaths, 'ratio' => self::ratio($row->frags, $row->deaths),
                        'ratioInfinite' => $row->deaths === 0 && $row->frags > 0];
                }
            }
            if ($own) {
                $startingSide = $match->resultFields[GameFields::STARTING_SIDE] ?? null;
                if (in_array($startingSide, ['CT', 'TT'], true)) {
                    $startingSides[$startingSide] ??= self::balance();
                    $this->addOutcome($startingSides[$startingSide], $won, $lost);
                }
                $this->addHalves($halves, $sides, $match, $subject === null ? $rows : [$rows[$subject]]);
                $this->addCombinations($combos, $rows, $won, $lost);
            }
        }

        $minimum = max(1, (int) ceil($ownMatches * $minimumPercent / 100));
        $ranked = $this->eligible($ranking, $minimum);
        foreach ($mapGroups as &$group) {
            $mapPlayers = $this->eligible($group['players'], max(1, (int) ceil($group['played'] * $minimumPercent / 100)));
            $group['king'] = $this->leader($mapPlayers, 'ratioOrder');
            unset($group['players']);
        }
        unset($group);
        $rankingOutput = array_map($this->publicPlayer(...), $ranked);

        return $this->withRatios($outcomes) + [
            'minimumMatches' => $minimum, 'playersWithStats' => count(array_filter($ranking, static fn ($row) => $row['appearances'] > 0)),
            'startingSides' => (object) array_map($this->withRatios(...), $startingSides),
            'ranking' => $rankingOutput, 'matches' => array_reverse($history), 'teamEvolution' => $series,
            'evolution' => $subject === null ? [] : ($trends[$subject] ?? []), 'comparisonEvolution' => $comparison === null ? [] : ($trends[$comparison] ?? []),
            'comparisonPlayers' => array_values($companions),
            'maps' => array_values(array_map($this->withRatios(...), $mapGroups)),
            'rivals' => array_values(array_map($this->withRatios(...), $rivals)),
            'synergies' => $this->synergies($combos), 'halves' => (object) $halves, 'sides' => (object) $sides, 'awards' => (object) $this->awards($ranked),
        ];
    }

    private static function balance(): array
    {
        return ['played' => 0, 'wins' => 0, 'draws' => 0, 'losses' => 0, 'roundsWon' => 0, 'roundsLost' => 0];
    }

    private function addOutcome(array &$balance, int $won, int $lost): void
    {
        ++$balance['played'];
        ++$balance[$won > $lost ? 'wins' : ($won === $lost ? 'draws' : 'losses')];
        $balance['roundsWon'] += $won;
        $balance['roundsLost'] += $lost;
    }

    private function withRatios(array $row): array
    {
        return $row + ['winRatio' => self::ratio($row['wins'], $row['played']),
            'roundWinRatio' => self::ratio($row['roundsWon'], $row['roundsWon'] + $row['roundsLost']),
            'roundDifference' => $row['roundsWon'] - $row['roundsLost']];
    }

    private static function ratio(int $a, int $b): ?float
    {
        return $b > 0 ? $a / $b : null;
    }

    private static function ratioOrder(int $frags, int $deaths): ?float
    {
        return $deaths === 0 && $frags > 0 ? INF : self::ratio($frags, $deaths);
    }

    private function mvp(array $players): ?PlayerResult
    {
        usort($players, static fn (PlayerResult $a, PlayerResult $b) =>
            [$b->frags - $b->deaths, self::ratioOrder($b->frags, $b->deaths) ?? -1, $b->frags, -$b->user->id]
            <=> [$a->frags - $a->deaths, self::ratioOrder($a->frags, $a->deaths) ?? -1, $a->frags, -$a->user->id]);
        return $players[0] ?? null;
    }

    private static function player(int $id, string $name): array
    {
        return ['userId' => $id, 'username' => $name, 'frags' => 0, 'deaths' => 0, 'appearances' => 0, 'mvps' => 0,
            'rounds' => 0, 'ratedFrags' => 0, 'ratedDeaths' => 0, 'called' => 0, 'attended' => 0, 'streak' => 0,
            'bestStreak' => 0, 'low' => null, 'high' => null, 'halfSamples' => 0, 'halfStats' => [0, 0, 0, 0]];
    }

    private function addPlayer(array &$row, PlayerResult $player, int $rounds, bool $mvp): void
    {
        ++$row['appearances'];
        $row['frags'] += $player->frags;
        $row['deaths'] += $player->deaths;
        $row['mvps'] += (int) $mvp;
        if ($rounds > 0) {
            $row['rounds'] += $rounds;
            $row['ratedFrags'] += $player->frags;
            $row['ratedDeaths'] += $player->deaths;
        }
        $row['streak'] = $player->frags > $player->deaths ? $row['streak'] + 1 : 0;
        $row['bestStreak'] = max($row['bestStreak'], $row['streak']);
        $ratio = self::ratio($player->frags, $player->deaths);
        if ($ratio !== null) {
            $row['low'] = min($row['low'] ?? $ratio, $ratio);
            $row['high'] = max($row['high'] ?? $ratio, $ratio);
            $row['finiteMatches'] = ($row['finiteMatches'] ?? 0) + 1;
        }
        $halves = [$player->firstFrags, $player->firstDeaths, $player->secondFrags, $player->secondDeaths];
        if (!in_array(null, $halves, true) && $halves[1] > 0 && $halves[3] > 0) {
            ++$row['halfSamples'];
            foreach ($halves as $index => $value) {
                $row['halfStats'][$index] += $value;
            }
        }
    }

    private function eligible(array $players, int $min): array
    {
        $players = array_values(array_filter($players, static fn ($row) => $row['appearances'] >= $min));
        foreach ($players as &$row) {
            [$firstFrags, $firstDeaths, $secondFrags, $secondDeaths] = $row['halfStats'];
            $row += ['ratio' => self::ratio($row['frags'], $row['deaths']),
                'ratioOrder' => self::ratioOrder($row['frags'], $row['deaths']),
                'ratioInfinite' => $row['deaths'] === 0 && $row['frags'] > 0,
                'difference' => $row['frags'] - $row['deaths'], 'kpr' => self::ratio($row['ratedFrags'], $row['rounds']),
                'dpr' => self::ratio($row['ratedDeaths'], $row['rounds']), 'loyalty' => self::ratio($row['attended'], $row['called']),
                'comeback' => $row['halfSamples'] ? $secondFrags / $secondDeaths - $firstFrags / $firstDeaths : null,
                'variation' => ($row['finiteMatches'] ?? 0) >= 2 ? $row['high'] - $row['low'] : null];
        }
        unset($row);
        usort($players, static fn ($a, $b) => [$b['frags'], -$b['deaths'], -$b['userId']] <=> [$a['frags'], -$a['deaths'], -$a['userId']]);
        return $players;
    }

    private function publicPlayer(array $row): array
    {
        return array_intersect_key($row, array_flip(['userId', 'username', 'frags', 'deaths', 'appearances', 'mvps', 'rounds', 'ratio', 'ratioInfinite', 'difference', 'kpr', 'dpr']));
    }

    private function leader(array $players, string $metric, bool $ascending = false, string $sample = 'appearances'): ?array
    {
        $players = array_values(array_filter($players, static fn ($row) => $row[$metric] !== null));
        usort($players, static fn ($a, $b) => [
            $ascending ? $a[$metric] : -$a[$metric], -$a[$sample], $a['userId'],
        ] <=> [$ascending ? $b[$metric] : -$b[$metric], -$b[$sample], $b['userId']]);
        if (!$players) {
            return null;
        }
        $winner = $players[0];
        $value = $winner[$metric];
        return ['userId' => $winner['userId'], 'name' => $winner['username'],
            'value' => is_infinite((float) $value) ? null : $value, 'infinite' => is_infinite((float) $value), 'sample' => $winner[$sample]];
    }

    private function awards(array $players): array
    {
        $awards = [];
        foreach ([
            'first' => ['frags'], 'kenny' => ['deaths'], 'maxKd' => ['ratioOrder'], 'minKd' => ['ratioOrder', true],
            'comeback' => ['comeback', false, 'halfSamples'], 'survivor' => ['dpr', true, 'rounds'],
            'loyal' => ['loyalty', false, 'called'], 'streak' => ['bestStreak'], 'rollerCoaster' => ['variation', false, 'finiteMatches'],
        ] as $key => $arguments) {
            if ($winner = $this->leader($players, ...$arguments)) {
                $awards[$key] = $winner;
            }
        }
        return $awards;
    }

    private function addHalves(array &$halves, array &$sides, Event $match, array $players): void
    {
        foreach (['first', 'second'] as $half) {
            $frags = array_filter(array_map(static fn ($p) => $p->{$half.'Frags'}, $players), static fn ($v) => $v !== null);
            $deaths = array_filter(array_map(static fn ($p) => $p->{$half.'Deaths'}, $players), static fn ($v) => $v !== null);
            $score = $match->roundHalves[$half] ?? null;
            if ($score === null && !$frags && !$deaths) {
                continue;
            }
            $this->addHalf($halves[$half], $score, $frags, $deaths);
            $startingSide = $match->resultFields[GameFields::STARTING_SIDE] ?? null;
            if (in_array($startingSide, ['CT', 'TT'], true)) {
                $side = 'first' === $half ? $startingSide : ('CT' === $startingSide ? 'TT' : 'CT');
                $this->addHalf($sides[$side], $score, $frags, $deaths);
            }
        }
    }

    private function addHalf(?array &$aggregate, ?array $score, array $frags, array $deaths): void
    {
        $aggregate ??= self::balance() + ['frags' => 0, 'deaths' => 0, 'fragSamples' => 0, 'deathSamples' => 0, 'playerSamples' => 0];
        if ($score !== null) {
            $this->addOutcome($aggregate, $score['won'], $score['lost']);
        }
        $aggregate['playerSamples'] += (int) ($frags || $deaths);
        $aggregate['fragSamples'] += (int) (bool) $frags;
        $aggregate['deathSamples'] += (int) (bool) $deaths;
        $aggregate['frags'] += array_sum($frags);
        $aggregate['deaths'] += array_sum($deaths);
        $aggregate = array_diff_key($aggregate, array_flip(['winRatio', 'roundWinRatio', 'roundDifference']));
        $aggregate = $this->withRatios($aggregate);
    }

    private function addCombinations(array &$combos, array $players, int $won, int $lost): void
    {
        ksort($players);
        $ids = array_keys($players);
        foreach ($ids as $i => $id) {
            for ($j = $i + 1, $count = count($ids); $j < $count; ++$j) {
                $this->combination($combos, [$players[$id], $players[$ids[$j]]], $won, $lost);
            }
        }
        if (count($players) === 5) {
            $this->combination($combos, array_values($players), $won, $lost);
        }
    }

    private function combination(array &$combos, array $players, int $won, int $lost): void
    {
        $ids = array_map(static fn ($row) => $row->user->id, $players);
        $key = implode(':', $ids);
        $combos[$key] ??= ['key' => $key, 'size' => count($players), 'names' => array_map(static fn ($row) => $row->user->displayName ?: $row->user->username, $players)] + self::balance();
        $this->addOutcome($combos[$key], $won, $lost);
    }

    private function synergies(array $combos): array
    {
        $qualified = array_values(array_map($this->withRatios(...), array_filter($combos, static fn ($row) => $row['played'] >= 3)));
        usort($qualified, static fn ($a, $b) => [$a['size'], -$a['winRatio'], -$a['played'], $a['key']]
            <=> [$b['size'], -$b['winRatio'], -$b['played'], $b['key']]);
        return $qualified;
    }

    private function team(Event $event): ?\App\Feature\Teams\Entity\Team
    {
        $scope = $event->scopes()[0] ?? null;

        return $scope instanceof Squad ? $scope->team : $scope;
    }

    private function mapKey(Event $event): string
    {
        $map = strtolower(trim($event->map));
        if (!$event->game || !in_array($event->game->code, ['CS2', 'CS:GO', 'CS:Source'], true)
            || !preg_match('/^(?:(?:de|cs|as)_)?[a-z0-9_]+$/D', $map)) {
            return '';
        }
        $map = in_array($map, ['dust2', 'train', 'nuke', 'aztec', 'cbble', 'inferno', 'prodigy', 'cpl_mill', 'cpl_fire'], true) ? 'de_'.$map : $map;
        return strtolower($event->game->code).'|'.$map;
    }

    private function rivalKey(string $name): string
    {
        $key = (string) preg_replace('/[^\pL\pN]+/u', '', mb_strtolower($name));
        return match ($key) {
            'survivalesports' => 'survival', 'co0lspirits', 'coolspirits' => 'coolspirit', default => $key,
        };
    }
}
