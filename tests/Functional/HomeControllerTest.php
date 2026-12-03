<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The pages only render the HTML shell; the data is loaded in JavaScript from the API.
 */
final class HomeControllerTest extends WebTestCase
{
    public function testHomePageIsDisplayed(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-home] [data-state="loading"]');
        self::assertSelectorExists('form[data-request-form] select[name="absenceType"]');
        self::assertSelectorExists('form[data-request-form] input[name="startDate"][type="date"]');
        self::assertSelectorExists('form[data-request-form] input[name="endDate"][type="date"]');
        self::assertSelectorExists('table [data-request-list]');
        // The user's part of the header is hidden until the profile is loaded
        self::assertSelectorExists('header [data-user-only][hidden] [data-logout]');
    }

    public function testTeamPageIsDisplayed(): void
    {
        $client = static::createClient();
        $client->request('GET', '/team');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-team] [data-state="loading"]');
        self::assertSelectorExists('table [data-request-list]');
        self::assertSelectorExists('dialog form[data-decision-form] textarea[name="comment"]');
    }

    public function testAdminUsersPageIsDisplayed(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin/users');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-admin] [data-state="loading"]');
        self::assertSelectorExists('form[data-user-form] input[name="email"][type="email"]');
        self::assertSelectorExists('form[data-user-form] input[name="plainPassword"][type="password"][minlength="8"]');
        self::assertSelectorExists('form[data-user-form] select[name="role"]');
        self::assertSelectorExists('form[data-user-form] select[name="manager"]');
        self::assertSelectorExists('table [data-user-list]');
        // The header link is shown to the administrator only, once the profile is loaded
        self::assertSelectorExists('header [data-role="ROLE_ADMIN"][hidden] a[href="/admin/users"]');
    }

    public function testLoginPageIsDisplayed(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form[data-login-form] input[name="email"][type="email"]');
        self::assertSelectorExists('form[data-login-form] input[name="password"][type="password"]');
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
