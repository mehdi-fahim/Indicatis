<?php

declare(strict_types=1);

namespace App\Tests\Indicator\Vacancy;

use App\Indicator\Vacancy\VacancyPatrimoineBuilder;
use PHPUnit\Framework\TestCase;

final class VacancyPatrimoineBuilderTest extends TestCase
{
    public function testVariationComparesOccupesBetweenReferenceAndPreviousMonth(): void
    {
        $builder = new VacancyPatrimoineBuilder();

        $result = $builder->build([
            ['periode' => '01-2026', 'total_logements' => 10_000, 'lots_vacants' => 100, 'lots_occupes' => 9_900],
            ['periode' => '02-2026', 'total_logements' => 10_050, 'lots_vacants' => 95, 'lots_occupes' => 9_955],
        ]);

        $variationKpi = $result['kpis'][2];
        self::assertSame('Variation M-1', $variationKpi['label']);
        self::assertSame('+55 occupes', $variationKpi['value']);
        self::assertSame(9_900, $variationKpi['compare']['previous_total']);
        self::assertSame(9_955, $variationKpi['compare']['current_total']);
        self::assertSame('+0,56 %', $variationKpi['delta']);
        self::assertSame(55, $result['variation']['count']);
        self::assertSame(50, $result['variation']['total']['count']);
    }

    public function testVariationShowsOccupesDeltaWhenPatrimoineTotalIsStable(): void
    {
        $builder = new VacancyPatrimoineBuilder();

        $result = $builder->build([
            ['periode' => '11-2025', 'total_logements' => 19_963, 'lots_vacants' => 401, 'lots_occupes' => 19_562],
            ['periode' => '12-2025', 'total_logements' => 19_963, 'lots_vacants' => 402, 'lots_occupes' => 19_561],
        ]);

        $variationKpi = $result['kpis'][2];
        self::assertSame('-1 occupes', $variationKpi['value']);
        self::assertSame(19_562, $variationKpi['compare']['previous_total']);
        self::assertSame(19_561, $variationKpi['compare']['current_total']);
        self::assertSame(0, $result['variation']['total']['count']);
        self::assertSame('-1 occupes', $result['variation']['label']);
        self::assertSame('', $result['comment']);
    }
}
