<?php

declare(strict_types=1);

namespace App\Indicator\Impayes;

use App\Security\Scope\ScopeResolver;

final class ImpayesOracleDataProvider implements ImpayesIndicatorProviderInterface
{
    public function __construct(
        private readonly ImpayesOracleRepository $repository,
        private readonly ImpayesAggregator $aggregator,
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
            'accounts_count' => $meta['accounts_count'],
            'total_montant' => $meta['total_montant'],
            'total_pla' => $meta['total_pla'],
            'tabs' => $tabs,
            'charts_config' => $this->extractChartsConfig($tabs),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildView(\App\Security\Scope\DataScope $scope): array
    {
        $state = $this->repository->aggregate($scope);

        return $this->aggregator->buildFromState($state, [
            'source' => 'Oracle — impaye_ama_2 (consultation)',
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
