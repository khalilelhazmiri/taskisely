<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationFailureEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTExpiredEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTInvalidEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTNotFoundEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aligns LexikJWT responses with the API error format ({status, message})
 * and returns the token lifetime with a successful login.
 */
final class JwtResponseSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            Events::AUTHENTICATION_SUCCESS => 'onSuccess',
            Events::AUTHENTICATION_FAILURE => 'onFailure',
            Events::JWT_INVALID => 'onInvalid',
            Events::JWT_NOT_FOUND => 'onNotFound',
            Events::JWT_EXPIRED => 'onExpired',
        ];
    }

    public function onSuccess(AuthenticationSuccessEvent $event): void
    {
        $data = $event->getData();
        $data['expiresIn'] = (int) ($_ENV['JWT_TTL'] ?? $_SERVER['JWT_TTL'] ?? 3600);
        $event->setData($data);
    }

    public function onFailure(AuthenticationFailureEvent $event): void
    {
        $status = $event->getResponse()?->getStatusCode() ?? Response::HTTP_UNAUTHORIZED;
        $message = Response::HTTP_TOO_MANY_REQUESTS === $status
            ? 'Too many login attempts, please try again in a minute.'
            : 'Invalid email or password.';

        $event->setResponse($this->error($status, $message));
    }

    public function onInvalid(JWTInvalidEvent $event): void
    {
        $event->setResponse($this->error(Response::HTTP_UNAUTHORIZED, 'Invalid token.'));
    }

    public function onNotFound(JWTNotFoundEvent $event): void
    {
        $event->setResponse($this->error(Response::HTTP_UNAUTHORIZED, 'Authentication required.'));
    }

    public function onExpired(JWTExpiredEvent $event): void
    {
        $event->setResponse($this->error(Response::HTTP_UNAUTHORIZED, 'Session expired, please log in again.'));
    }

    private function error(int $status, string $message): JsonResponse
    {
        return new JsonResponse(['status' => $status, 'message' => $message], $status);
    }
}
