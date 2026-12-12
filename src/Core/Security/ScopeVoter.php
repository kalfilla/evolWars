<?php

namespace App\Core\Security;

use App\Feature\Announcements\Entity\Announcement;
use App\Feature\Events\Entity\Event;
use App\Feature\Teams\Entity\Membership;
use App\Feature\Teams\Entity\Squad;
use App\Feature\Teams\Entity\Team;
use App\Feature\Users\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** Grants management actions only within the user's Team, Squad, or global scope. */
final class ScopeVoter extends Voter
{
    public const RANK = ['member' => 1, 'war-arranger' => 2, 'admin' => 3, 'owner' => 4];
    private const REQUIRED = ['ver' => 1, 'organizar' => 2, 'gestionar' => 3, 'poseer' => 4];

    public function __construct(private EntityManagerInterface $em) {}

    public function rank(User $user, Team|Squad $scope): int
    {
        $filter = ['user' => $user, 'state' => 'active'];
        $repository = $this->em->getRepository(Membership::class);
        $direct = $repository->findOneBy($filter + [
            $scope instanceof Team ? 'team' : 'squad' => $scope,
        ]);
        $rank = $direct === null ? 0 : (self::RANK[$direct->role] ?? 0);
        if ($scope instanceof Squad) {
            $inherited = $this->rank($user, $scope->team);
            if ($inherited >= self::RANK['admin']) {
                return max($rank, $inherited);
            }
        }

        return $rank;
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return isset(self::REQUIRED[$attribute]) && (
            $subject instanceof Team || $subject instanceof Squad || $subject instanceof Event
            || $subject instanceof Announcement || $subject instanceof User || $subject === null
        );
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User || !$user->active) {
            return false;
        }
        if (in_array($user->globalRole, ['admin', 'superadmin'], true)) {
            return true;
        }

        return match (true) {
            $subject instanceof User => $attribute === 'ver' || ($attribute === 'gestionar' && $user === $subject),
            $subject instanceof Announcement => $this->announcementAllowed($subject, $attribute, $user, $token),
            $subject instanceof Event => $this->eventAllowed($user, $subject, $attribute),
            $subject instanceof Team && $attribute === 'ver' => $this->rank($user, $subject) > 0
                || (bool) $this->em->getRepository(Membership::class)->createQueryBuilder('m')
                    ->select('COUNT(m.id)')->join('m.squad', 's')
                    ->where("s.team = :team AND m.user = :user AND m.state = 'active'")
                    ->setParameter('team', $subject)->setParameter('user', $user)->getQuery()->getSingleScalarResult(),
            $subject instanceof Team, $subject instanceof Squad => $this->rank($user, $subject) >= self::REQUIRED[$attribute],
            default => false,
        };
    }
    private function eventAllowed(User $user, Event $event, string $attribute): bool
    {
        $scopes = $event->scopes();
        if ('ver' === $attribute) {
            $minimum = 'draft' === $event->status ? self::RANK['war-arranger'] : self::RANK['member'];

            return array_any($scopes, fn (Team|Squad $scope): bool => $this->rank($user, $scope) >= $minimum);
        }

        return $scopes && array_all($scopes, fn (Team|Squad $scope): bool => $this->rank($user, $scope) >= self::REQUIRED[$attribute]);
    }

    private function announcementAllowed(Announcement $notice, string $attribute, User $user, TokenInterface $token): bool
    {
        $audience = $notice->audience();
        if ('ver' === $attribute) {
            return !$audience || array_any($audience, fn (Team|Squad $scope): bool =>
                $this->voteOnAttribute('ver', $scope, $token));
        }

        return $audience && array_all($audience, fn (Team|Squad $scope): bool =>
            $this->rank($user, $scope) >= self::RANK[$scope instanceof Team ? 'admin' : 'war-arranger']);
    }

}
