<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomeControllerTest extends WebTestCase
{
    public function testHomePageIsDisplayed(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Gestion des congés');
        self::assertSelectorExists('[data-api-status]');
        self::assertSelectorCount(3, 'nav .join-item');
        self::assertSelectorTextContains('.navbar-end', 'Connexion');
    }

    public function testApiEntrypointIsReachableFromTheFrontEnd(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api', server: ['HTTP_ACCEPT' => 'application/ld+json']);

        self::assertResponseIsSuccessful();
        // On vérifie le type de contenu, pas le suffixe "; charset=..." qui peut varier
        self::assertStringStartsWith(
            'application/ld+json',
            (string) $client->getResponse()->headers->get('content-type'),
        );
    }
}
