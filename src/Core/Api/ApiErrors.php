<?php

namespace App\Core\Api;

use Doctrine\DBAL\Exception\ConstraintViolationException;
use Lexik\Bundle\JWTAuthenticationBundle\{Event\JWTFailureEventInterface, Events};
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\{ExceptionEvent, ResponseEvent};
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/** Converts validation, authentication, and access failures into consistent API responses. */
final class ApiErrors
{
    #[AsEventListener(event: Events::JWT_NOT_FOUND)]
    #[AsEventListener(event: Events::JWT_INVALID)]
    #[AsEventListener(event: Events::JWT_EXPIRED)]
    public function token(JWTFailureEventInterface $event): void
    {
        $event->setResponse(new JsonResponse(['error' => 'Se necesita un token de acceso válido.'], 401, ['WWW-Authenticate' => 'Bearer']));
    }

    #[AsEventListener(priority: -10)]
    public function onException(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }
        $error = $event->getThrowable();
        $status = match (true) {
            $error instanceof HttpExceptionInterface => $error->getStatusCode(),
            $error instanceof ConstraintViolationException => 409,
            default => 500,
        };
        $message = match ($status) {
            403 => 'No tienes permiso para realizar esta acción.',
            404 => 'No se ha encontrado el recurso.',
            405 => 'El método HTTP no está permitido.',
            500 => 'Ha ocurrido un error interno.',
            default => $error instanceof HttpExceptionInterface ? $error->getMessage() : 'La operación entra en conflicto con los datos existentes.',
        };
        $event->setResponse(new JsonResponse(['error' => $message, 'detail' => $message], $status, $error instanceof HttpExceptionInterface ? $error->getHeaders() : []));
    }

    #[AsEventListener]
    public function onResponse(ResponseEvent $event): void
    {
        if (str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            $event->getResponse()->headers->set('Cache-Control', 'private, no-store');
            $event->getResponse()->headers->set('Referrer-Policy', 'no-referrer');
        }
    }
}
