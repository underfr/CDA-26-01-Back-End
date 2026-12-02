<?php

namespace App\EventListener;

use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationFailureEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Lexik\Bundle\JWTAuthenticationBundle\Response\JWTAuthenticationFailureResponse;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Puts the JWT bundle's 401 responses ({"code": 401, "message": "..."}) in the problem+json
 * format API Platform uses for every other error (SEC-2, BR-100), keeping their message.
 *
 * Covers a failed login and a missing, invalid or expired token.
 */
#[AsEventListener(event: Events::AUTHENTICATION_FAILURE)]
#[AsEventListener(event: Events::JWT_NOT_FOUND)]
#[AsEventListener(event: Events::JWT_INVALID)]
#[AsEventListener(event: Events::JWT_EXPIRED)]
final class AuthenticationFailureListener
{
    public function __invoke(AuthenticationFailureEvent $event): void
    {
        $response = $event->getResponse();
        $status = $response?->getStatusCode() ?? Response::HTTP_UNAUTHORIZED;
        $message = $response instanceof JWTAuthenticationFailureResponse ? $response->getMessage() : 'Unauthorized';

        $event->setResponse(new JsonResponse(
            [
                'type' => '/errors/'.$status,
                'title' => 'An error occurred',
                'status' => $status,
                'detail' => $message,
            ],
            $status,
            ['Content-Type' => 'application/problem+json', 'WWW-Authenticate' => 'Bearer'],
        ));
    }
}
