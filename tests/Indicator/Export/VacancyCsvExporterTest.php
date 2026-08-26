<?php

declare(strict_types=1);

namespace App\Tests\Indicator\Export;

use App\Indicator\Demo\VacancyIndicatorDemoData;
use App\Indicator\Export\VacancyCsvExporter;
use PHPUnit\Framework\TestCase;

final class VacancyCsvExporterTest extends TestCase
{
    public function testExportContainsAllSectionsAndFullLotDetail(): void
    {
        $data = (new VacancyIndicatorDemoData())->buildExport();
        $csv = (new VacancyCsvExporter())->export($data, 'Perimetre global', 'Administrateur test');

        self::assertStringStartsWith("\xEF\xBB\xBF", $csv);
        self::assertStringContainsString('# SYNTHESE', $csv);
        self::assertStringContainsString('# EVOLUTION_MENSUELLE', $csv);
        self::assertStringContainsString('# DETAIL_LOTS_VACANTS', $csv);
        self::assertStringContainsString('A-204', $csv);
        self::assertGreaterThanOrEqual(25, \count($data['vacant_lots']));
    }

    public function testExportIncludesTabSectionsWhenTabsPresent(): void
    {
        $classifier = new \App\Indicator\Vacancy\VacancyMotifClassifier();
        $aggregator = new \App\Indicator\Vacancy\VacancyAggregator($classifier, new \App\Indicator\Vacancy\VacancyTabBuilder($classifier));
        $parser = new \App\Indicator\Vacancy\VacancyWideRowParser();
        $lots = $parser->parseRows([
            [
                'R01_ESI' => 'LC4700.02.02.0201',
                'R01_TYPO' => 'F2',
                'R01_NATURE' => 'APPARTEMENT',
                'R01_ESO' => 'AEST',
                'R01_DATEN' => "'07-2026",
                'R01_NBLOG' => 100,
                'R01_NVAC' => 1,
                'R01_NIND' => 0,
                'R01_NDEM' => 0,
                'R01_PERTEVAC' => 100,
                'R01_PERTIND' => 0,
                'R01_DELVAC' => 30,
                'R01_NBVAC' => 0,
                'R01_MOTIF' => 'BON A LOUER',
                'R01_1DATEN' => "'06-2026",
                'R01_1NBLOG' => 100,
                'R01_1NVAC' => 0,
                'R01_1MOTIF' => '',
            ],
        ]);
        $export = $aggregator->buildExport($aggregator->build($lots, ['source' => 'test']));
        $csv = (new VacancyCsvExporter())->export($export, 'Test', 'User');

        self::assertStringContainsString('# ONGLET_GLOBAL_KPI', $csv);
        self::assertStringContainsString('# GRAPHIQUE_GLOBAL_', $csv);
        self::assertStringContainsString('Categorie', $csv);
    }

    public function testExportVacantLotsOnlyContainsFilteredRows(): void
    {
        $classifier = new \App\Indicator\Vacancy\VacancyMotifClassifier();
        $aggregator = new \App\Indicator\Vacancy\VacancyAggregator($classifier, new \App\Indicator\Vacancy\VacancyTabBuilder($classifier));
        $parser = new \App\Indicator\Vacancy\VacancyWideRowParser();
        $lots = $parser->parseRows([
            [
                'R01_ESI' => 'LOT-A',
                'R01_TYPO' => 'F2',
                'R01_NATURE' => 'APPARTEMENT',
                'R01_ESO' => 'AEST',
                'R01_DATEN' => "'07-2026",
                'R01_NBLOG' => 100,
                'R01_NVAC' => 1,
                'R01_NIND' => 0,
                'R01_NDEM' => 0,
                'R01_PERTEVAC' => 100,
                'R01_PERTIND' => 10,
                'R01_DELVAC' => 30,
                'R01_NBVAC' => 0,
                'R01_MOTIF' => 'BON A LOUER',
                'R01_1DATEN' => "'06-2026",
                'R01_1NBLOG' => 100,
                'R01_1NVAC' => 0,
                'R01_1MOTIF' => '',
            ],
            [
                'R01_ESI' => 'LOT-B',
                'R01_TYPO' => 'F3',
                'R01_NATURE' => 'APPARTEMENT',
                'R01_ESO' => 'AEST',
                'R01_DATEN' => "'07-2026",
                'R01_NBLOG' => 100,
                'R01_NVAC' => 1,
                'R01_NIND' => 0,
                'R01_NDEM' => 0,
                'R01_PERTEVAC' => 200,
                'R01_PERTIND' => 0,
                'R01_DELVAC' => 400,
                'R01_NBVAC' => 0,
                'R01_MOTIF' => 'DEMOLITION',
                'R01_1DATEN' => "'06-2026",
                'R01_1NBLOG' => 100,
                'R01_1NVAC' => 0,
                'R01_1MOTIF' => '',
            ],
        ]);
        $export = $aggregator->buildExport($aggregator->build($lots, ['source' => 'test']));
        $csv = (new VacancyCsvExporter())->exportVacantLots($export, 'Test', 'User', 'conjoncturelle');

        self::assertStringContainsString('# LOTS_VACANTS', $csv);
        self::assertStringContainsString('LOT-A', $csv);
        self::assertStringNotContainsString('LOT-B', $csv);
    }
}
