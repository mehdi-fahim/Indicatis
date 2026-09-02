<?php

declare(strict_types=1);

namespace App\Indicator\Impayes;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class ImpayesSampleDataProvider implements ImpayesIndicatorProviderInterface
{
    public function __construct(
        private readonly ImpayesWideRowParser $parser,
        private readonly ImpayesAggregator $aggregator,
        #[Autowire('%app.impayes.sample_path%')]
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
    private function buildView(): array
    {
        $state = $this->aggregateFromFile();

        return $this->aggregator->buildFromState($state, [
            'source' => 'Fixture test — structure identique Oracle',
        ]);
    }

    private function aggregateFromFile(): ImpayesAggregationState
    {
        $state = new ImpayesAggregationState();

        if (!is_readable($this->samplePath)) {
            return $state;
        }

        $handle = fopen($this->samplePath, 'rb');

        if (false === $handle) {
            return $state;
        }

        $headers = fgetcsv($handle, 0, ';', '"', '');

        if (false === $headers) {
            fclose($handle);

            return $state;
        }

        $columnIndex = [];

        foreach ($headers as $i => $header) {
            $name = strtoupper(trim((string) $header, " \t\n\r\"'"));

            if ('' !== $name) {
                $columnIndex[$name] = $i;
            }
        }

        while (($cells = fgetcsv($handle, 0, ';', '"', '')) !== false) {
            $row = [];

            foreach ($columnIndex as $name => $index) {
                $row[$name] = $cells[$index] ?? '';
            }

            $this->parser->feedRow($row, $state);
        }

        fclose($handle);

        return $state;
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
