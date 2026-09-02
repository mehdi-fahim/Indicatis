<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class VacancyIndicatorControllerTest extends WebTestCase
{
    public function testAuthenticatedUserCanViewVacancyIndicatorPreview(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/connexion');
        $client->submit($crawler->selectButton('Se connecter')->form([
            '_username' => 'admin',
            '_password' => 'admin123',
        ]));
        $client->followRedirect();

        $client->request('GET', '/indicateurs/vacance');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h2', 'Vacance du patrimoine');
        self::assertSelectorExists('[data-controller~="vacancy-tabs"]');
        self::assertSelectorExists('[data-controller~="indicator-charts"]');
        self::assertSelectorTextContains('.indicator-header', 'Donnees reelles');
        self::assertSelectorExists('.stat-card');
        self::assertSelectorExists('.vacancy-tab-nav');
        self::assertSelectorExists('[data-vacancy-tab-panel="global"]');
        self::assertSelectorExists('[data-vacancy-tab-panel="current"]');
        self::assertSelectorExists('[data-vacancy-tab-panel="structural"]');
        self::assertSelectorExists('[data-vacancy-tab-panel="synthesis"]');
    }

    public function testCsvExportIsDownloadableWithFullData(): void
    {
        $client = $this->loginAsAdmin();
        $client->request('GET', '/indicateurs/vacance/export/csv');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'text/csv; charset=UTF-8');
        $disposition = $client->getResponse()->headers->get('content-disposition');
        self::assertNotFalse($disposition);
        self::assertStringContainsString('attachment', $disposition);
        self::assertStringContainsString('# DETAIL_LOTS_VACANTS', $client->getResponse()->getContent());
        self::assertStringContainsString('# EVOLUTION_MENSUELLE', $client->getResponse()->getContent());
    }

    public function testPdfExportIsDownloadable(): void
    {
        $client = $this->loginAsAdmin();
        $client->request('GET', '/indicateurs/vacance/export/pdf');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/pdf');
        $content = $client->getResponse()->getContent();
        self::assertStringStartsWith('%PDF', $content);
    }

    public function testVacantLotsCsvExportIsDownloadableAndFiltered(): void
    {
        $client = $this->loginAsAdmin();
        $client->request('GET', '/indicateurs/vacance/export/lots.csv?category=conjoncturelle');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'text/csv; charset=UTF-8');
        $content = $client->getResponse()->getContent();
        self::assertStringContainsString('# LOTS_VACANTS', $content);
        self::assertStringContainsString('Vacance conjoncturelle', $content);
        self::assertStringContainsString('Perte vacance (EUR)', $content);
    }

    public function testVacancyPageShowsLotsExportInsteadOfTable(): void
    {
        $client = $this->loginAsAdmin();
        $crawler = $client->request('GET', '/indicateurs/vacance');

        self::assertResponseIsSuccessful();
        self::assertGreaterThan(0, $crawler->filter('a[href*="export/lots.csv"]')->count());
        self::assertSelectorTextContains('body', 'Exporter la liste (CSV)');
    }

    private function loginAsAdmin(): \Symfony\Bundle\FrameworkBundle\KernelBrowser
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/connexion');
        $client->submit($crawler->selectButton('Se connecter')->form([
            '_username' => 'admin',
            '_password' => 'admin123',
        ]));
        $client->followRedirect();

        return $client;
    }
}
