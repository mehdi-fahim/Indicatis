<?php

declare(strict_types=1);

namespace App\Indicator\Vacancy;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Provider de secours pour les tests automatises (sans Oracle).
 */
final class VacancySampleDataProvider implements VacancyIndicatorProviderInterface
{
    public function __construct(
        private readonly VacancyWideRowParser $parser,
        private readonly VacancyPatrimoineBuilder $patrimoineBuilder,
        private readonly VacancyAggregator $aggregator,
        #[Autowire('%app.vacancy.sample_path%')]
        private readonly string $samplePath,
    ) {
    }

    public function buildPage(): array
    {
        $view = $this->buildView();
        $meta = $view['meta'];
        $tabs = $view['tabs'];

        return [
            'updated_at' => $meta['updated_at'],
            'period_label' => $meta['period_label'],
            'source' => $meta['source'],
            'total_lots' => $meta['total_lots'],
            'lots_perimetre' => $meta['lots_perimetre'] ?? 0,
            'vacant_lots_count' => $meta['vacant_lots_count'],
            'vacancy_rate' => $meta['vacancy_rate'],
            'tabs' => $tabs,
            'charts_config' => $this->extractChartsConfig($tabs),
        ];
    }

    public function buildExport(): array
    {
        return $this->aggregator->buildExport($this->buildView());
    }

    /**
     * @return array<string, mixed>
     */
    private function buildView(): array
    {
        $lots = $this->loadLots();
        $patrimoine = $this->patrimoineBuilder->buildFromLots($lots);

        return $this->aggregator->build($lots, [
            'patrimoine' => $patrimoine,
            'agency_synthesis' => null,
            'source' => 'Fixture test — structure identique Oracle',
        ]);
    }

    /**
     * @param array<string, mixed> $tabs
     *
     * @return array<string, array<string, mixed>>
     */
    private function extractChartsConfig(array $tabs): array
    {
        $config = [];

        foreach ($tabs as $tabId => $tab) {
            if (!isset($tab['charts']) || !\is_array($tab['charts'])) {
                continue;
            }

            $config[$tabId] = $tab['charts'];
        }

        return $config;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadLots(): array
    {
        if (!is_readable($this->samplePath)) {
            return [];
        }

        return $this->parser->parse((string) file_get_contents($this->samplePath));
    }
}
