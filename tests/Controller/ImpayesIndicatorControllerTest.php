<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ImpayesIndicatorControllerTest extends WebTestCase
{
    public function testIndexRendersTabsAndCharts(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/connexion');
        $client->submit($crawler->selectButton('Se connecter')->form([
            '_username' => 'admin',
            '_password' => 'admin123',
        ]));
        $client->followRedirect();

        $client->request('GET', '/indicateurs/impayes');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.indicator-header', 'Impayes locataires');
        self::assertSelectorExists('[data-controller~="impayes-tabs"]');
        self::assertSelectorExists('.stat-card');
        self::assertSelectorExists('[data-chart="global:impayes_evolution"]');
        self::assertSelectorExists('[data-controller~="impayes-groupe-chart"] select.groupe-select');
    }
}
