<?php

namespace App\Feature\Calendar\Controller;

use App\Feature\Calendar\Application\Calendar;
use App\Core\DateTime\Dates;
use App\Feature\Calendar\Application\OpenSeries;
use App\Core\Api\Resources;
use App\Core\Security\Visibility;
use App\Feature\Events\Entity\Event;
use App\Feature\Users\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Response};
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/** Handles calendar feed, subscription, and event action HTTP requests. */
final class CalendarController extends AbstractController
{
    public function __construct(private Calendar $calendar, private EntityManagerInterface $em) {}

    #[Route('/api/calendar/token', methods: ['POST', 'DELETE'])]
    public function token(\Symfony\Component\HttpFoundation\Request $request): Response
    {
        $user = $this->getUser();
        $token = $request->isMethod('POST') ? bin2hex(random_bytes(32)) : null;
        $user->calendarHash = $token ? hash('sha256', $token) : null;
        $this->em->flush();
        if (!$token) {
            return new Response(null, 204);
        }
        return $this->json(['url' => '/api/calendar/feed/'.$token.'.ics'], 201);
    }

    #[Route('/api/calendar/feed/{userToken}.ics', requirements: ['userToken' => '[a-f0-9]{64}'], methods: ['GET'])]
    public function feed(string $userToken, OpenSeries $series): Response
    {
        $user = $this->em->getRepository(User::class)->findOneBy([
            'calendarHash' => hash('sha256', $userToken), 'active' => true,
        ]) ?? throw new NotFoundHttpException();
        $series->expand($user, ['start' => Dates::now()->modify('-1 year')->format(DATE_ATOM), 'end' => Dates::now()->modify('+4 years')->format(DATE_ATOM)]);
        $query = $this->em->getRepository(Event::class)->createQueryBuilder('r')
            ->where("r.status IN ('published', 'cancelled')")
            ->andWhere('r.endsAt >= :since')->setParameter('since', Dates::now()->modify('-1 year'))
            ->andWhere('r.startsAt < :until')->setParameter('until', Dates::now()->modify('+5 years'))
            ->orderBy('r.startsAt', 'ASC');
        Visibility::apply($query, $user, 'events');

        return $this->download($query->getQuery()->toIterable(), 'evolwars.ics', false);
    }

    #[Route('/api/events/{id}/ics', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function event(int $id, Resources $resources): Response
    {
        $event = $resources->find(Event::class, $id);
        $this->denyAccessUnlessGranted('ver', $event);

        return $this->download([$event], 'evolwars-'.$id.'.ics', true);
    }

    private function download(iterable $events, string $name, bool $attachment): Response
    {
        return new Response($this->calendar->render($events), 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => ($attachment ? 'attachment' : 'inline').'; filename="'.$name.'"',
        ]);
    }
}
