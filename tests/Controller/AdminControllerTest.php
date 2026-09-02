<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AdminControllerTest extends WebTestCase
{
    public function testAdminCanAccessAccessList(): void
    {
        $client = $this->createAuthenticatedClient('admin');

        $client->request('GET', '/administration/acces');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h2', 'Acces Indicatis');
        self::assertSelectorTextContains('table', 'ADMIN');
    }

    public function testAdminCanFilterAccessByService(): void
    {
        $client = $this->createAuthenticatedClient('admin');

        $client->request('GET', '/administration/acces', [
            'access_admin_filter' => [
                'service' => 'Location',
                'submit' => '',
            ],
        ]);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'MANAGER1');
        self::assertSelectorTextNotContains('table', 'ADMIN');
    }

    public function testAdminCanToggleAccessFlags(): void
    {
        $client = $this->createAuthenticatedClient('admin');
        $crawler = $client->request('GET', '/administration/acces');

        $token = $crawler
            ->filter('[aria-label="Administrateur MANAGER1"]')
            ->attr('data-access-toggle-token-value');

        $client->request('POST', '/administration/acces/MANAGER1/toggle', [
            '_token' => $token,
            'field' => 'is_admin',
            'value' => '1',
        ], [], [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
        ]);

        self::assertResponseIsSuccessful();
    }

    public function testAgencyUserSeesRestrictedScopeOnDashboard(): void
    {
        $client = $this->createAuthenticatedClient('standard');

        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'AEST');
    }

    public function testLegacyRoutesRedirectToAccessScreen(): void
    {
        $client = $this->createAuthenticatedClient('admin');

        $client->request('GET', '/administration/utilisateurs');
        self::assertResponseRedirects('/administration/acces');

        $client->request('GET', '/administration/services');
        self::assertResponseRedirects('/administration/acces');
    }

    public function testNonAdminCannotAccessAdministration(): void
    {
        $client = $this->createAuthenticatedClient('standard');

        $client->request('GET', '/administration/acces');
        self::assertResponseStatusCodeSame(403);
    }

    private function createAuthenticatedClient(string $username): KernelBrowser
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/connexion');
        $form = $crawler->selectButton('Se connecter')->form([
            '_username' => $username,
            '_password' => 'admin123',
        ]);
        $client->submit($form);
        self::assertResponseRedirects('/');

        return $client;
    }
}
