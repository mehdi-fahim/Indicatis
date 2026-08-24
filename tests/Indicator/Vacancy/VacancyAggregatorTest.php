<?php

declare(strict_types=1);

namespace App\Tests\Indicator\Vacancy;

use App\Indicator\Vacancy\VacancyAggregator;
use App\Indicator\Vacancy\VacancyMotifClassifier;
use App\Indicator\Vacancy\VacancyPatrimoineBuilder;
use App\Indicator\Vacancy\VacancyTabBuilder;
use App\Indicator\Vacancy\VacancyWideRowParser;
use PHPUnit\Framework\TestCase;

final class VacancyAggregatorTest extends TestCase
{
    public function testBuildProducesChartsAndVacantLotsFromSample(): void
    {
        $classifier = new VacancyMotifClassifier();
        $patrimoineBuilder = new VacancyPatrimoineBuilder();
        $aggregator = new VacancyAggregator($classifier, new VacancyTabBuilder($classifier));
        $parser = new VacancyWideRowParser();

        $lots = $parser->parseRows($this->sampleOracleRows());
        $patrimoine = $patrimoineBuilder->buildFromLots($lots);
        $view = $aggregator->build($lots, ['patrimoine' => $patrimoine, 'source' => 'test']);

        self::assertArrayHasKey('charts', $view);
        self::assertArrayHasKey('tabs', $view);
        self::assertArrayHasKey('global', $view['tabs']);
        self::assertArrayHasKey('patrimoine_compare', $view['tabs']['global']['charts']);
        self::assertArrayHasKey('current', $view['tabs']);
        self::assertArrayHasKey('structural', $view['tabs']);
        self::assertArrayHasKey('synthesis', $view['tabs']);
        self::assertNotEmpty($view['charts']['trend']['labels']);

        $export = $aggregator->buildExport($view);
        self::assertArrayHasKey('vacant_lots', $export);
        self::assertArrayHasKey('monthly', $export);
        self::assertArrayHasKey('tabs', $export);
        self::assertArrayHasKey('global', $export['tabs']);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sampleOracleRows(): array
    {
        return [
            [
                'R01_ESI' => 'LC4700.02.02.0201',
                'R01_TYPO' => 'F2',
                'R01_NATURE' => 'APPARTEMENT',
                'R01_ESO' => 'AEST',
                'R01_DATEN' => "'07-2026",
                'R01_NBLOG' => 19864,
                'R01_NVAC' => 1,
                'R01_NIND' => 0,
                'R01_NDEM' => 0,
                'R01_PERTEVAC' => 321.23,
                'R01_PERTIND' => 0,
                'R01_DELVAC' => 120,
                'R01_NBVAC' => 0,
                'R01_MOTIF' => 'BON A LOUER',
                'R01_1DATEN' => "'06-2026",
                'R01_1NBLOG' => 19864,
                'R01_1NVAC' => 1,
                'R01_1MOTIF' => 'BON A LOUER',
            ],
        ];
    }
}
