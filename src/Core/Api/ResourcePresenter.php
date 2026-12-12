<?php

declare(strict_types=1);

namespace App\Core\Api;

use App\Core\DateTime\Dates;
use App\Feature\Announcements\Entity\Announcement;
use App\Feature\Announcements\Entity\ReadReceipt;
use App\Feature\Events\Entity\Attendance;
use App\Feature\Events\Entity\Event;
use App\Feature\Events\Application\EventScopes;
use App\Feature\Teams\Entity\Membership;
use App\Feature\Teams\Entity\Squad;
use App\Feature\Teams\Entity\Team;
use App\Feature\Users\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/** Builds consistent REST representations for the generic and feature-specific collection endpoints. */
final class ResourcePresenter
{
    public function __construct(
        private EntityManagerInterface $em,
        private AuthorizationCheckerInterface $authorizationChecker,
    ) {}

    /** Convert a domain entity into its API representation for the current viewer. */
    public function present(object $entity, User $viewer): array
    {
        $result = Representation::of(
            $entity,
            $entity instanceof User && $this->authorizationChecker->isGranted('gestionar', $entity),
        );

        if ($entity instanceof User && $entity !== $viewer && !$this->authorizationChecker->isGranted('gestionar', $entity)) {
            unset($result['avatar'], $result['settings']);
        }

        if ($entity instanceof Team) {
            $result['standalone'] = !$this->em->getRepository(Squad::class)->count(['team' => $entity]);
            $result['hasOrganizers'] = (bool) $this->em->getRepository(Membership::class)->count(['team' => $entity, 'role' => 'war-arranger']);
            $result['hasEvents'] = EventScopes::hasEvents($this->em, $entity);
        }

        if ($entity instanceof Squad) {
            $result['hasEvents'] = EventScopes::hasEvents($this->em, $entity);
        }

        if ($entity instanceof Event) {
            $attendance = $this->em->getRepository(Attendance::class)->findOneBy(['event' => $entity, 'user' => $viewer]);
            $result['attendance'] = $attendance?->status === 'tentative' ? null : $attendance?->status;
            $result['selected'] = $attendance?->selected ?? false;
            $result['canOrganize'] = $this->authorizationChecker->isGranted('organizar', $entity);
            $result['canEdit'] = 'cancelled' !== $entity->status && $result['canOrganize']
                && ($entity->endsAt > Dates::now() || $this->authorizationChecker->isGranted('poseer', $entity));
            $result['canRecordResult'] = $result['canOrganize'] && $entity->canRecordResult()
                && 'published' === $entity->status && $entity->endsAt <= Dates::now();
        } elseif ($entity instanceof Announcement) {
            $receipt = $this->em->getRepository(ReadReceipt::class)->findOneBy(['announcement' => $entity, 'user' => $viewer]);
            $result['canManage'] = $this->authorizationChecker->isGranted('gestionar', $entity);
            $result['acknowledgedAt'] = Representation::date($receipt?->acknowledgedAt);
            $result['seenAt'] = $result['readAt'] = Representation::date($receipt?->seenAt);
            $result['hiddenAt'] = Representation::date($receipt?->hiddenAt);
            $result['active'] = $entity->expiresAt === null || $entity->expiresAt > Dates::now();
        }

        return $result;
    }
}
