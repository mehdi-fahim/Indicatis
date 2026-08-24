<?php

declare(strict_types=1);

namespace App\Indicator\Vacancy;

/**
 * Transforme les lignes patrimoine Oracle en KPI / graphiques COMEX (onglet Global).
 */
final class VacancyPatrimoineBuilder
{
    private const MONTH_LABELS = [
        '01' => 'Janvier', '02' => 'Fevrier', '03' => 'Mars', '04' => 'Avril',
        '05' => 'Mai', '06' => 'Juin', '07' => 'Juillet', '08' => 'Aout',
        '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Decembre',
    ];

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array<string, mixed>
     */
    public function build(array $rows): array
    {
        $monthly = $this->normalizeRows($rows);

        if ([] === $monthly) {
            return $this->empty();
        }

        $reference = $monthly[\array_key_last($monthly)];
        $comparison = $this->findComparisonMonth($monthly, $reference);

        $deltaTotal = $reference['total_logements'] - $comparison['total_logements'];
        $deltaPct = $comparison['total_logements'] > 0
            ? round($deltaTotal / $comparison['total_logements'] * 100, 2)
            : 0.0;

        return [
            'reference' => $reference,
            'comparison' => $comparison,
            'variation' => [
                'count' => $deltaTotal,
                'rate' => $deltaPct,
                'label' => $this->formatVariation($deltaTotal, $deltaPct),
            ],
            'monthly' => $monthly,
            'kpis' => [
                [
                    'label' => $reference['label'],
                    'value' => $this->fmtInt($reference['total_logements']),
                    'hint' => 'Patrimoine total (NBLOG)',
                    'delta' => '',
                    'trend' => 'brand',
                ],
                [
                    'label' => $comparison['label'],
                    'value' => $this->fmtInt($comparison['total_logements']),
                    'hint' => 'Mois de comparaison',
                    'delta' => '',
                    'trend' => 'brand',
                ],
                [
                    'label' => 'Variation',
                    'value' => ($deltaTotal >= 0 ? '+' : '').$this->fmtInt($deltaTotal).' logements',
                    'hint' => $this->formatVariation($deltaTotal, $deltaPct),
                    'delta' => ($deltaPct >= 0 ? '+' : '').str_replace('.', ',', (string) $deltaPct).' %',
                    'trend' => $deltaTotal >= 0 ? 'ok' : 'warn',
                ],
                [
                    'label' => 'Lots vacants',
                    'value' => $this->fmtInt($reference['lots_vacants']),
                    'hint' => 'Taux '.$this->fmtRate($reference['taux_vacance']).' %',
                    'delta' => '',
                    'trend' => 'warn',
                ],
            ],
            'charts' => [
                'patrimoine_compare' => [
                    'labels' => [$comparison['short_label'], $reference['short_label']],
                    'total' => [$comparison['total_logements'], $reference['total_logements']],
                    'occupes' => [$comparison['lots_occupes'], $reference['lots_occupes']],
                ],
                'patrimoine_evolution' => [
                    'labels' => array_column($monthly, 'short_label'),
                    'total' => array_column($monthly, 'total_logements'),
                    'occupes' => array_column($monthly, 'lots_occupes'),
                    'vacants' => array_column($monthly, 'lots_vacants'),
                ],
            ],
            'comment' => \sprintf(
                'Patrimoine de %s a %s logements entre %s et %s.',
                $this->fmtInt($comparison['total_logements']),
                $this->fmtInt($reference['total_logements']),
                $comparison['label'],
                $reference['label'],
            ),
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    private function normalizeRows(array $rows): array
    {
        $monthly = [];

        foreach ($rows as $row) {
            $normalized = [];

            foreach ($row as $key => $value) {
                $normalized[strtolower((string) $key)] = $value;
            }

            $period = trim((string) ($normalized['periode'] ?? ''), " '\"");
            $total = (int) ($normalized['total_logements'] ?? 0);
            $vacants = (int) ($normalized['lots_vacants'] ?? 0);

            if ('' === $period || $total <= 0) {
                continue;
            }

            $occupes = (int) ($normalized['lots_occupes'] ?? max(0, $total - $vacants));
            $rate = round($vacants / $total * 100, 2);

            $monthly[$period] = [
                'periode' => $period,
                'label' => $this->periodLabel($period),
                'short_label' => $this->shortPeriod($period),
                'total_logements' => $total,
                'lots_vacants' => $vacants,
                'lots_occupes' => $occupes,
                'taux_vacance' => $rate,
            ];
        }

        ksort($monthly);

        return array_values($monthly);
    }

    /**
     * @param list<array<string, mixed>> $monthly
     *
     * @return array<string, mixed>
     */
    private function findComparisonMonth(array $monthly, array $reference): array
    {
        $year = $this->extractYear($reference['periode']);

        foreach ($monthly as $row) {
            if ($this->extractYear($row['periode']) === $year && str_starts_with($row['periode'], '01-')) {
                return $row;
            }
        }

        return $monthly[0];
    }

    /**
     * @return array<string, mixed>
     */
    private function empty(): array
    {
        return [
            'reference' => [],
            'comparison' => [],
            'variation' => ['count' => 0, 'rate' => 0.0, 'label' => '—'],
            'monthly' => [],
            'kpis' => [],
            'charts' => [
                'patrimoine_compare' => ['labels' => [], 'total' => [], 'occupes' => []],
                'patrimoine_evolution' => ['labels' => [], 'total' => [], 'occupes' => [], 'vacants' => []],
            ],
            'comment' => '',
        ];
    }

    private function periodLabel(string $period): string
    {
        if (preg_match('/(\d{2})-(\d{4})/', $period, $m)) {
            return (self::MONTH_LABELS[$m[1]] ?? $m[1]).' '.$m[2];
        }

        return $period;
    }

    private function shortPeriod(string $period): string
    {
        if (preg_match('/(\d{2})-(\d{4})/', $period, $m)) {
            return (self::MONTH_LABELS[$m[1]] ?? $m[1]);
        }

        return $period;
    }

    private function extractYear(string $period): string
    {
        if (preg_match('/(\d{4})/', $period, $m)) {
            return $m[1];
        }

        return '';
    }

    private function formatVariation(int $delta, float $rate): string
    {
        $sign = $delta >= 0 ? '+' : '';

        return $sign.$this->fmtInt($delta).' logements · '.$sign.str_replace('.', ',', (string) $rate).' %';
    }

    private function fmtInt(int $value): string
    {
        return number_format($value, 0, ',', ' ');
    }

    private function fmtRate(float $value): string
    {
        return str_replace('.', ',', (string) $value);
    }

    /**
     * @param list<array<string, mixed>> $lots
     *
     * @return array<string, mixed>
     */
    public function buildFromLots(array $lots): array
    {
        $byPeriod = [];

        foreach ($lots as $lot) {
            foreach ($lot['months'] as $month) {
                $period = (string) ($month['period'] ?? '');

                if ('' === $period) {
                    continue;
                }

                if (!isset($byPeriod[$period])) {
                    $byPeriod[$period] = ['total_logements' => 0, 'lots_vacants' => 0];
                }

                $byPeriod[$period]['total_logements'] = max(
                    $byPeriod[$period]['total_logements'],
                    (int) ($month['nblog'] ?? 0),
                );

                if (1 === (int) ($month['nvac'] ?? 0)) {
                    ++$byPeriod[$period]['lots_vacants'];
                }
            }
        }

        $rows = [];

        foreach ($byPeriod as $period => $data) {
            $rows[] = [
                'periode' => $period,
                'total_logements' => $data['total_logements'],
                'lots_vacants' => $data['lots_vacants'],
                'lots_occupes' => max(0, $data['total_logements'] - $data['lots_vacants']),
            ];
        }

        return $this->build($rows);
    }
}
