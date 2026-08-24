<?php

declare(strict_types=1);

namespace App\Indicator\Vacancy;

use App\Security\Scope\ScopeResolver;

/**
 * Charge les donnees vacance depuis Oracle (requetes dediees par graphique).
 */
final class VacancyOracleDataProvider implements VacancyIndicatorProviderInterface
{
    public function __construct(
        private readonly VacancyOracleRepository $repository,
        private readonly VacancyPatrimoineBuilder $patrimoineBuilder,
        private readonly VacancyAggregator $aggregator,
        private readonly ScopeResolver $scopeResolver,
    ) {
    }

    public function buildPage(): array
    {
        $scope = $this->scopeResolver->resolve();
        $view = $this->buildView($scope);
        $tabs = $view['tabs'];
        $meta = $view['meta'];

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
        $scope = $this->scopeResolver->resolve();

        return $this->aggregator->buildExport($this->buildView($scope));
    }

    /**
     * @return array<string, mixed>
     */
    private function buildView(\App\Security\Scope\DataScope $scope): array
    {
        $patrimoineRows = $this->repository->fetchPatrimoineMonthly($scope);
        $patrimoine = $this->patrimoineBuilder->build($patrimoineRows);

        $lots = $this->repository->fetchVacantLotsDetail($scope);
        $agencySynthesis = $this->repository->fetchAgencySynthesis($scope);
        $monthlySplit = $this->repository->fetchMonthlyCategoryChart($scope);
        $typologyAll = $this->repository->fetchTypologyChart($scope);

        return $this->aggregator->build($lots, [
            'patrimoine' => $patrimoine,
            'agency_synthesis' => $agencySynthesis,
            'monthly_split' => $monthlySplit,
            'typology_all' => $typologyAll,
            'source' => 'Oracle — requetes vacances (consultation)',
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
}
