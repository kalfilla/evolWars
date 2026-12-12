<?php

namespace App\Feature\Announcements\Controller;

use App\Core\DateTime\Dates;
use App\Core\Api\Input;
use App\Core\Api\Pagination;
use App\Core\Api\Representation;
use App\Core\Api\Resources;
use App\Feature\Announcements\Entity\Announcement;
use App\Feature\Announcements\Entity\ReadHistory;
use App\Feature\Announcements\Entity\ReadReceipt;
use App\Feature\Users\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/announcements/{id}', requirements: ['id' => '\d+'])]
/** Handles announcement read receipts, personal dismissal, and audit endpoints. */
final class AnnouncementController extends AbstractController
{
    public function __construct(private Resources $resources, private EntityManagerInterface $em) {}

    #[Route('/read', methods: ['PUT'])]
    #[Route('/reads/{userId}', requirements: ['userId' => '\d+'], methods: ['DELETE'])]
    public function read(int $id, ?int $userId = null): Response
    {
        $announcement = $this->resources->find(Announcement::class, $id);
        $this->denyAccessUnlessGranted($userId === null ? 'ver' : 'gestionar', $announcement);
        $actor = $this->getUser();
        $user = $userId === null ? $actor : $this->resources->find(User::class, $userId);
        return $this->em->wrapInTransaction(function () use ($announcement, $actor, $user, $userId): Response {
            $this->em->lock($announcement, LockMode::PESSIMISTIC_WRITE);
            $filters = ['announcement' => $announcement, 'user' => $user];
            $receipt = $this->em->getRepository(ReadReceipt::class)->findOneBy($filters);
            if ($userId === null) {
                if ($announcement->expiresAt !== null && $announcement->expiresAt <= Dates::now()) {
                    throw new ConflictHttpException('The announcement has expired.');
                }
                if (!$receipt) {
                    $receipt = new ReadReceipt();
                    $receipt->announcement = $announcement;
                    $receipt->user = $user;
                    $receipt->seenAt = Dates::now();
                    $this->em->persist($receipt);
                    $this->record($announcement, $user, $actor, 'seen');
                }

                return $this->json(['seenAt' => Representation::date($receipt->seenAt), 'readAt' => Representation::date($receipt->seenAt)]);
            }
            if ($receipt) {
                $this->em->remove($receipt);
                $this->record($announcement, $user, $actor, 'reset');
            }

            return new Response(null, 204);
        });
    }

    #[Route('/acknowledge', methods: ['PUT'])]
    public function acknowledge(int $id): JsonResponse
    {
        $announcement = $this->resources->find(Announcement::class, $id);
        $reader = $this->getUser();

        return $this->em->wrapInTransaction(function () use ($announcement, $reader): JsonResponse {
            $this->em->refresh($announcement, LockMode::PESSIMISTIC_WRITE);
            $this->denyAccessUnlessGranted('ver', $announcement);
            $now = Dates::now();
            if (!$announcement->acknowledgementRequired || ($announcement->expiresAt !== null && $announcement->expiresAt <= $now)) {
                throw new ConflictHttpException('This announcement cannot be acknowledged.');
            }

            $receipt = $this->em->getRepository(ReadReceipt::class)->findOneBy(['announcement' => $announcement, 'user' => $reader]);
            if (null === $receipt) {
                $receipt = new ReadReceipt();
                $receipt->announcement = $announcement;
                $receipt->user = $reader;
                $receipt->seenAt = $now;
                $this->em->persist($receipt);
                $this->record($announcement, $reader, $reader, 'seen');
            }
            if (null === $receipt->acknowledgedAt) {
                $receipt->acknowledgedAt = $now;
                $this->record($announcement, $reader, $reader, 'ack');
            }

            return $this->json([
                'seenAt' => Representation::date($receipt->seenAt),
                'acknowledgedAt' => Representation::date($receipt->acknowledgedAt),
            ]);
        });
    }

    #[Route('/dismiss', methods: ['PUT'])]
    public function dismiss(int $id): JsonResponse
    {
        $announcement = $this->resources->find(Announcement::class, $id);
        $this->denyAccessUnlessGranted('ver', $announcement);
        $reader = $this->getUser();
        return $this->em->wrapInTransaction(function () use ($announcement, $reader): JsonResponse {
            $this->em->lock($announcement, LockMode::PESSIMISTIC_WRITE);
            $receipt = $this->em->getRepository(ReadReceipt::class)->findOneBy(['announcement' => $announcement, 'user' => $reader]);
            if (!$receipt) {
                throw new ConflictHttpException('Mark the announcement as read first.');
            }
            if ($announcement->acknowledgementRequired && $receipt->acknowledgedAt === null) {
                throw new ConflictHttpException('Acknowledge the announcement before dismissing it.');
            }
            if ($receipt->hiddenAt === null) {
                $receipt->hiddenAt = Dates::now();
                $this->record($announcement, $reader, $reader, 'dismissed');
            }
            return $this->json(['hiddenAt' => Representation::date($receipt->hiddenAt)]);
        });
    }

    #[Route('/reads/reset', methods: ['PUT'])]
    public function resetAll(int $id): JsonResponse
    {
        $announcement = $this->resources->find(Announcement::class, $id);
        $this->denyAccessUnlessGranted('gestionar', $announcement);
        $actor = $this->getUser();
        return $this->em->wrapInTransaction(function () use ($announcement, $actor): JsonResponse {
            $this->em->lock($announcement, LockMode::PESSIMISTIC_WRITE);
            $receipts = $this->em->getRepository(ReadReceipt::class)->findBy(['announcement' => $announcement]);
            foreach ($receipts as $receipt) {
                $this->record($announcement, $receipt->user, $actor, 'reset');
                $this->em->remove($receipt);
            }
            $this->em->flush();
            return $this->json(['reset' => count($receipts)]);
        });
    }

    #[Route('/reads', methods: ['GET'])]
    public function reads(int $id, Request $request): JsonResponse
    {
        $announcement = $this->resources->find(Announcement::class, $id);
        $this->denyAccessUnlessGranted('gestionar', $announcement);
        $params = $request->query->all();
        Input::only($params, ['page', 'limit']);
        $page = Input::queryInt($params['page'] ?? '1', 'page', 1000000);
        $limit = Pagination::limit($params['limit'] ?? null);
        $repository = $this->em->getRepository(ReadReceipt::class);
        $filter = ['announcement' => $announcement];

        return $this->json([
            'items' => array_map(static fn (ReadReceipt $receipt) => [
                'userId' => $receipt->user->id, 'username' => $receipt->user->username,
                'seenAt' => Representation::date($receipt->seenAt), 'readAt' => Representation::date($receipt->seenAt),
                'hiddenAt' => Representation::date($receipt->hiddenAt),
                'acknowledgedAt' => Representation::date($receipt->acknowledgedAt),
            ], $repository->findBy($filter, ['seenAt' => 'DESC', 'id' => 'DESC'], $limit, ($page - 1) * $limit)),
            'total' => $repository->count($filter), 'page' => $page, 'limit' => $limit,
            'pages' => Pagination::pages($repository->count($filter), $limit),
        ]);
    }

    #[Route('/read-history', methods: ['GET'])]
    public function history(int $id, Request $request): JsonResponse
    {
        $announcement = $this->resources->find(Announcement::class, $id);
        $this->denyAccessUnlessGranted('gestionar', $announcement);
        $params = $request->query->all();
        Input::only($params, ['userId', 'username', 'action', 'start', 'end', 'page', 'limit', 'order', 'ciai']);
        $page = Input::queryInt($params['page'] ?? '1', 'page', 1000000);
        $limit = Pagination::limit($params['limit'] ?? null);
        $order = Input::choice($params['order'] ?? 'desc', 'order', ['asc', 'desc']);
        $query = $this->em->getRepository(ReadHistory::class)->createQueryBuilder('h')
            ->where('h.announcement = :announcement')->setParameter('announcement', $announcement);
        Resources::range($query, $params, 'h.occurredAt');
        if (isset($params['userId'])) {
            $query->andWhere('IDENTITY(h.reader) = :reader')
                ->setParameter('reader', Input::queryInt($params['userId'], 'userId', 2147483647));
        }
        if (isset($params['username'])) {
            $username = Input::text($params['username'], 'username', 100);
            $ciai = Input::choice($params['ciai'] ?? 'true', 'ciai', ['true', 'false']) === 'true';
            $query->andWhere($ciai ? 'UNACCENT(LOWER(h.username)) = UNACCENT(LOWER(:username))' : 'h.username = :username')
                ->setParameter('username', $username);
        }
        if (isset($params['action'])) {
            $query->andWhere('h.action = :action')->setParameter('action', Input::choice($params['action'], 'action', ['seen', 'reset', 'dismissed', 'ack']));
        }
        $total = (int) (clone $query)->select('COUNT(h.id)')->getQuery()->getSingleScalarResult();
        $history = $query->orderBy('h.occurredAt', $order)->addOrderBy('h.id', $order)
            ->setFirstResult(($page - 1) * $limit)->setMaxResults($limit)->getQuery()->getResult();

        return $this->json([
            'items' => array_map(static fn (ReadHistory $row) => [
                'userId' => $row->reader?->id, 'actorId' => $row->performedBy?->id,
                'username' => $row->username, 'actor' => $row->actor, 'action' => $row->action,
                'occurredAt' => Representation::date($row->occurredAt),
            ], $history),
            'total' => $total, 'page' => $page, 'limit' => $limit, 'pages' => Pagination::pages($total, $limit),
        ]);
    }

    private function record(Announcement $notice, User $user, User $actor, string $action): void
    {
        $history = new ReadHistory();
        $history->announcement = $notice;
        $history->reader = $user;
        $history->performedBy = $actor;
        $history->username = $user->username;
        $history->actor = $actor->username;
        $history->action = $action;
        $history->occurredAt = Dates::now();
        $this->em->persist($history);
    }
}
