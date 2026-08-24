<?php

declare(strict_types=1);

namespace App\Tests\Indicator\Vacancy;

use App\Indicator\Vacancy\VacancyWideRowParser;
use PHPUnit\Framework\TestCase;

final class VacancyWideRowParserTest extends TestCase
{
    private VacancyWideRowParser $parser;

    protected function setUp(): void
    {
        $this->parser = new VacancyWideRowParser();
    }

    public function testParseRowsFromOracleResult(): void
    {
        $lots = $this->parser->parseRows([
            [
                'R01_ESI' => 'LC4700.02.02.0201',
                'R01_TYPO' => 'F2',
                'R01_NATURE' => 'APPARTEMENT',
                'R01_ESO' => 'AEST',
                'R01_DATEN' => "'07-2026",
                'R01_NBLOG' => 19864,
                'R01_NVAC' => 0,
                'R01_NIND' => 0,
                'R01_NDEM' => 0,
                'R01_PERTEVAC' => 0,
                'R01_PERTIND' => 0,
                'R01_DELVAC' => 0,
                'R01_NBVAC' => 0,
                'R01_MOTIF' => '',
            ],
        ]);

        self::assertCount(1, $lots);
        self::assertSame('LC4700.02.02.0201', $lots[0]['esi']);
        self::assertSame(12, \count($lots[0]['months']));
        self::assertSame(19864, $lots[0]['months'][0]['nblog']);
    }

    public function testResolveVacancyDaysPrefersDelvac(): void
    {
        self::assertSame(120, VacancyWideRowParser::resolveVacancyDays(120, 6421));
        self::assertSame(45, VacancyWideRowParser::resolveVacancyDays(0, 45));
        self::assertNull(VacancyWideRowParser::resolveVacancyDays(0, 6421));
    }
}
