<?php

declare(strict_types=1);

namespace App\Indicator\Impayes;

/**
 * Transforme les agregats impayes en KPI, graphiques et tableaux.
 */
final class ImpayesAggregator
{
    private const MONTH_LABELS = [
        '01' => 'Jan', '02' => 'Fev', '03' => 'Mar', '04' => 'Avr',
        '05' => 'Mai', '06' => 'Juin', '07' => 'Juil', '08' => 'Aou',
        '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec',
    ];

    public function __construct(
        private readonly ImpayesTabBuilder $tabBuilder,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    public function buildFromState(ImpayesAggregationState $state, array $context = []): array
    {
        if ($state->isEmpty()) {
            return $this->emptyView($context);
        }

        $monthly = $this->formatMonthly($state->monthly);
        $current = $monthly[0] ?? ['montant' => 0.0, 'pla' => 0, 'period' => ''];
        $previous = $monthly[1] ?? ['montant' => 0.0, 'pla' => 0, 'period' => ''];
        $deltaMontant = $current['montant'] - $previous['montant'];
        $deltaPla = $current['pla'] - $previous['pla'];
        $avgPlaMontant = $current['pla'] > 0 ? $current['montant'] / $current['pla'] : 0.0;

        $view = [
            'meta' => [
                'title' => 'Impayes locataires',
                'period_label' => $this->formatPeriodLabel((string) $current['period']),
                'period_code' => (string) $current['period'],
                'updated_at' => (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('d/m/Y'),
                'accounts_count' => $state->accountsCount,
                'total_montant' => round($current['montant'], 2),
                'total_pla' => (int) $current['pla'],
                'avg_pla_montant' => round($avgPlaMontant, 2),
                'delta_montant' => round($deltaMontant, 2),
                'delta_pla' => $deltaPla,
                'source' => (string) ($context['source'] ?? 'Oracle — impaye_ama_2'),
            ],
            'monthly' => $monthly,
            'by_groupe' => $this->sortGroups($state->byGroupe),
            'groupe_evolution' => $this->formatGroupeEvolution($state->groupeMonthly, $monthly),
            'by_agency' => $this->sortGroups($state->byAgency),
        ];

        return [
            'meta' => $view['meta'],
            'tabs' => $this->tabBuilder->build($view),
        ];
    }

    /**
     * @param list<array<string, mixed>> $accounts
     *
     * @return array<string, mixed>
     */
    public function build(array $accounts, array $context = []): array
    {
        $state = new ImpayesAggregationState();

        foreach ($accounts as $account) {
            if (!isset($account['months'])) {
                continue;
            }

            ++$state->accountsCount;

            foreach ($account['months'] as $slot => $month) {
                if ('' !== ($month['period'] ?? '') && '' === $state->monthly[$slot]['period']) {
                    $state->monthly[$slot]['period'] = (string) $month['period'];
                }

                $state->monthly[$slot]['montant'] += (float) ($month['montant'] ?? 0);
                $state->monthly[$slot]['pla'] += (int) ($month['pla'] ?? 0);
            }
        }

        return $this->buildFromState($state, $context);
    }

    /**
     * @param list<array{period: string, montant: float, pla: int}> $raw
     *
     * @return list<array<string, mixed>>
     */
    private function formatMonthly(array $raw): array
    {
        $monthly = [];

        foreach ($raw as $row) {
            $period = (string) $row['period'];
            $monthly[] = [
                'period' => $period,
                'label' => $this->shortPeriod($period),
                'montant' => round((float) $row['montant'], 2),
                'pla' => (int) $row['pla'],
            ];
        }

        return $monthly;
    }

    /**
     * @param array<string, array{label: string, montant: float, pla: int}> $groups
     *
     * @return list<array{label: string, montant: float, pla: int}>
     */
    private function sortGroups(array $groups): array
    {
        uasort($groups, static fn (array $a, array $b): int => $b['montant'] <=> $a['montant']);

        return array_values(array_map(static function (array $row): array {
            $row['montant'] = round($row['montant'], 2);

            return $row;
        }, $groups));
    }

    /**
     * @param array<string, array{label: string, monthly: list<array{montant: float, pla: int}>}> $groupeMonthly
     * @param list<array<string, mixed>>                                                          $monthly
     *
     * @return array{labels: list<string>, groups: list<array<string, mixed>>, default: string}
     */
    private function formatGroupeEvolution(array $groupeMonthly, array $monthly): array
    {
        $labels = array_column($monthly, 'label');
        $groups = [];

        foreach ($groupeMonthly as $row) {
            $montants = array_map(
                static fn (array $month): float => round((float) $month['montant'], 2),
                $row['monthly'],
            );
            $plas = array_map(
                static fn (array $month): int => (int) $month['pla'],
                $row['monthly'],
            );

            $groups[] = [
                'label' => $row['label'],
                'montants' => $montants,
                'plas' => $plas,
                'current_montant' => $montants[0] ?? 0.0,
                'current_pla' => $plas[0] ?? 0,
            ];
        }

        usort($groups, static fn (array $a, array $b): int => $b['current_montant'] <=> $a['current_montant']);

        return [
            'labels' => $labels,
            'groups' => $groups,
            'default' => $groups[0]['label'] ?? '',
        ];
    }

    /**
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    private function emptyView(array $context = []): array
    {
        return [
            'meta' => [
                'title' => 'Impayes locataires',
                'period_label' => '—',
                'period_code' => '',
                'updated_at' => (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('d/m/Y'),
                'accounts_count' => 0,
                'total_montant' => 0.0,
                'total_pla' => 0,
                'avg_pla_montant' => 0.0,
                'delta_montant' => 0.0,
                'delta_pla' => 0,
                'source' => (string) ($context['source'] ?? 'Aucune donnee'),
            ],
            'tabs' => $this->tabBuilder->build([
                'meta' => ['accounts_count' => 0, 'total_montant' => 0, 'total_pla' => 0, 'avg_pla_montant' => 0, 'delta_montant' => 0, 'delta_pla' => 0, 'period_label' => '—'],
                'monthly' => [],
                'by_groupe' => [],
                'groupe_evolution' => ['labels' => [], 'groups' => [], 'default' => ''],
                'by_agency' => [],
            ]),
        ];
    }

    private function formatPeriodLabel(string $period): string
    {
        if (preg_match('/(\d{2})-(\d{4})/', $period, $m)) {
            return (self::MONTH_LABELS[$m[1]] ?? $m[1]).' '.$m[2];
        }

        if (preg_match('/(\d{4})-(\d{2})/', $period, $m)) {
            return (self::MONTH_LABELS[$m[2]] ?? $m[2]).' '.$m[1];
        }

        return '' !== $period ? $period : '—';
    }

    private function shortPeriod(string $period): string
    {
        if (preg_match('/(\d{2})-(\d{4})/', $period, $m)) {
            return self::MONTH_LABELS[$m[1]] ?? $m[1];
        }

        if (preg_match('/(\d{4})-(\d{2})/', $period, $m)) {
            return self::MONTH_LABELS[$m[2]] ?? $m[2];
        }

        return $period;
    }
}
