<?php

declare(strict_types=1);

namespace App\Tests\Indicator\Export;

use App\Indicator\Export\VacancyPdfChartRenderer;
use App\Indicator\Vacancy\VacancyAggregator;
use App\Indicator\Vacancy\VacancyMotifClassifier;
use App\Indicator\Vacancy\VacancyPatrimoineBuilder;
use App\Indicator\Vacancy\VacancyTabBuilder;
use App\Indicator\Vacancy\VacancyWideRowParser;
use PHPUnit\Framework\TestCase;

final class VacancyPdfChartRendererTest extends TestCase
{
    public function testRenderAllProducesImagesFromTabs(): void
    {
        $classifier = new VacancyMotifClassifier();
        $aggregator = new VacancyAggregator($classifier, new VacancyTabBuilder($classifier));
        $parser = new VacancyWideRowParser();
        $lots = $parser->parseRows($this->sampleRows());
        $patrimoine = (new VacancyPatrimoineBuilder())->buildFromLots($lots);
        $view = $aggregator->build($lots, ['patrimoine' => $patrimoine, 'source' => 'test']);
        $export = $aggregator->buildExport($view);

        $charts = (new VacancyPdfChartRenderer())->renderAll($export);

        self::assertNotEmpty($charts);
        self::assertStringStartsWith('data:image/svg+xml;base64,', $charts[0]['image']);
        self::assertNotEmpty($charts[0]['title']);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sampleRows(): array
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
