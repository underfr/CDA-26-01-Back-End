<?php

namespace App\Tests\Unit\EventListener;

use App\EventListener\AuthenticationFailureListener;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationFailureEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTExpiredEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTInvalidEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTNotFoundEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Response\JWTAuthenticationFailureResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

/**
 * Unit tests for the listener that formats 401 responses (SEC-2).
 *
 * Test plan references: UT-AF-01 (docs/test-plan.md).
 */
final class AuthenticationFailureListenerTest extends TestCase
{
    /**
     * @param class-string<AuthenticationFailureEvent> $eventClass
     */
    #[TestDox('UT-AF-01 A 401 from the JWT bundle becomes problem+json with the same message: $message')]
    #[DataProvider('failures')]
    public function testFailureBecomesProblemJson(string $eventClass, string $message): void
    {
        // Arrange
        $event = new $eventClass(new AuthenticationException(), new JWTAuthenticationFailureResponse($message));

        // Act
        (new AuthenticationFailureListener())($event);

        // Assert
        $response = $event->getResponse();
        self::assertSame(401, $response->getStatusCode());
        self::assertSame('application/problem+json', $response->headers->get('Content-Type'));
        self::assertSame('Bearer', $response->headers->get('WWW-Authenticate'));
        self::assertSame(
            ['type' => '/errors/401', 'title' => 'An error occurred', 'status' => 401, 'detail' => $message],
            json_decode((string) $response->getContent(), true),
        );
    }

    /**
     * @return iterable<string, array{class-string<AuthenticationFailureEvent>, string}>
     */
    public static function failures(): iterable
    {
        yield 'wrong password' => [AuthenticationFailureEvent::class, 'Invalid credentials.'];
        yield 'no token' => [JWTNotFoundEvent::class, 'JWT Token not found'];
        yield 'invalid token' => [JWTInvalidEvent::class, 'Invalid JWT Token'];
        yield 'expired token' => [JWTExpiredEvent::class, 'Expired JWT Token'];
    }
}
