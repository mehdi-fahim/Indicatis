<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AdminControllerTest extends WebTestCase
{
    public function testAdminCanAccessUsersList(): void
    {
        $client = $this->createAuthenticatedClient('admin');

        $client->request('GET', '/administration/utilisateurs');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h2', 'Utilisateurs actifs');
        self::assertSelectorTextContains('table', 'ADMIN');
    }

    public function testAdminCanFilterUsersByService(): void
    {
        $client = $this->createAuthenticatedClient('admin');

        $client->request('GET', '/administration/utilisateurs', [
            'user_admin_filter' => [
                'serviceCode' => 'LOC',
                'submit' => '',
            ],
        ]);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'MANAGER1');
        self::assertSelectorTextNotContains('table', 'ADMIN');
    }

    public function testAdminCanAccessServicesList(): void
    {
        $client = $this->createAuthenticatedClient('admin');

        $client->request('GET', '/administration/services');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h2', 'Services metier');
        self::assertSelectorTextContains('table', 'Location');
    }

    public function testNonAdminCannotAccessAdministration(): void
    {
        $client = $this->createAuthenticatedClient('standard');

        $client->request('GET', '/administration/utilisateurs');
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
