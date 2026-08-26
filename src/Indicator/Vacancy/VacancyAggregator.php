<?php

declare(strict_types=1);

namespace App\Indicator\Vacancy;

/**
 * Transforme les lots normalises en KPI, graphiques et tableaux pour la page / exports.
 */
final class VacancyAggregator
{
    private const MONTH_LABELS = [
        '01' => 'Jan', '02' => 'Fev', '03' => 'Mar', '04' => 'Avr',
        '05' => 'Mai', '06' => 'Juin', '07' => 'Juil', '08' => 'Aou',
        '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec',
    ];

    public function __construct(
        private readonly VacancyMotifClassifier $motifClassifier,
        private readonly VacancyTabBuilder $tabBuilder,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $lots
     * @param array<string, mixed>       $context
     *
     * @return array<string, mixed>
     */
    public function build(array $lots, array $context = []): array
    {
        $totalLots = \count($lots);
        $patrimoine = $context['patrimoine'] ?? null;
        $source = (string) ($context['source'] ?? 'Oracle — requetes vacances');

        if (0 === $totalLots && (null === $patrimoine || [] === ($patrimoine['monthly'] ?? []))) {
            return $this->emptyView();
        }
        $currentPeriod = $lots[0]['months'][0]['period'] ?? (string) ($patrimoine['reference']['periode'] ?? '');
        $monthly = $this->aggregateMonthly($lots, $totalLots);
        $vacantLots = $this->extractVacantLots($lots, 0);
        $vacantCount = \count($vacantLots);
        $rate = $totalLots > 0 ? round($vacantCount / $totalLots * 100, 1) : 0.0;
        $avgDays = $this->averageDays($vacantLots);
        $totalLoss = array_sum(array_map(static fn (array $l): float => $l['perte_totale'], $vacantLots));

        $previousVacant = \count($this->extractVacantLots($lots, 1));
        $previousRate = $totalLots > 0 ? round($previousVacant / $totalLots * 100, 1) : 0.0;

        $orgTotal = (int) ($patrimoine['reference']['total_logements'] ?? 0);
        $orgVacants = (int) ($patrimoine['reference']['lots_vacants'] ?? $vacantCount);
        $orgRate = (float) ($patrimoine['reference']['taux_vacance'] ?? $rate);

        if ($orgTotal > 0) {
            $rate = $orgRate;
            $vacantCount = $orgVacants;
        }

        $view = [
            'meta' => [
                'title' => 'Vacance du patrimoine',
                'period_label' => $this->formatPeriodLabel($currentPeriod),
                'period_code' => $currentPeriod,
                'updated_at' => (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('d/m/Y'),
                'generated_at' => (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('d/m/Y H:i'),
                'total_lots' => $orgTotal > 0 ? $orgTotal : $totalLots,
                'lots_perimetre' => $totalLots,
                'vacant_lots_count' => $vacantCount,
                'vacancy_rate' => $rate,
                'target_rate' => 3.5,
                'avg_days_vacant' => $avgDays,
                'total_loss' => round($totalLoss, 2),
                'source' => $source,
            ],
            'kpis_display' => [
                [
                    'label' => 'Taux de vacance',
                    'value' => $this->fmtPercent($rate),
                    'delta' => $this->fmtDeltaPt($rate - $previousRate),
                    'trend' => $rate <= $previousRate ? 'down' : 'up',
                    'hint' => $orgTotal > 0 ? 'patrimoine '.$this->fmtInt($orgTotal).' logements' : $totalLots.' lots perimetre',
                ],
                [
                    'label' => 'Lots vacants',
                    'value' => (string) $vacantCount,
                    'delta' => $this->fmtDeltaCount($vacantCount - $previousVacant),
                    'trend' => $vacantCount <= $previousVacant ? 'down' : 'up',
                    'hint' => 'mois '.$this->shortPeriod($currentPeriod),
                ],
                [
                    'label' => 'Duree moyenne',
                    'value' => null !== $avgDays ? $avgDays.' j' : '—',
                    'delta' => '',
                    'trend' => 'warn',
                    'hint' => 'lots vacants avec jours',
                ],
                [
                    'label' => 'Perte financiere',
                    'value' => $this->fmtEuro($totalLoss),
                    'delta' => '',
                    'trend' => 'warn',
                    'hint' => 'PERTEVAC + PERTIND',
                ],
            ],
            'charts' => [
                'trend' => [
                    'labels' => array_column($monthly, 'label'),
                    'vacancy_count' => array_column($monthly, 'vacant_count'),
                    'vacancy_rate' => array_column($monthly, 'vacancy_rate'),
                ],
                'motifs' => $this->countBy($vacantLots, 'motif'),
                'typology' => $this->countBy($vacantLots, 'typo'),
                'sector' => $this->countBy($vacantLots, 'eso'),
                'nature' => $this->countBy($vacantLots, 'nature'),
                'duration' => $this->durationChart($vacantLots),
                'financial' => $this->financialChart($vacantLots),
                'typology_all' => $context['typology_all'] ?? $this->countAllLotsBy($lots, 'typo'),
            ],
            'monthly' => $monthly,
            'table' => \array_slice($vacantLots, 0, 10),
            'vacant_lots' => $vacantLots,
            'all_lots' => $this->flattenAllLots($lots),
            'patrimoine' => $patrimoine,
            'agency_synthesis' => $context['agency_synthesis'] ?? null,
            'monthly_split' => $context['monthly_split'] ?? null,
        ];

        $view['tabs'] = $this->tabBuilder->build($lots, $view);

        return $view;
    }

    /**
     * Format export enrichi (compatible VacancyCsvExporter).
     *
     * @param array<string, mixed> $view
     *
     * @return array<string, mixed>
     */
    public function buildExport(array $view): array
    {
        $meta = $view['meta'];
        $vacantLots = $view['vacant_lots'];
        $tabs = $view['tabs'] ?? [];
        $patrimoine = $view['patrimoine'] ?? null;

        $export = [
            'meta' => $meta,
            'tabs' => $tabs,
            'patrimoine' => $patrimoine,
            'kpis_display' => $view['kpis_display'],
            'kpis' => [
                ['indicateur' => 'Taux de vacance (%)', 'valeur' => $meta['vacancy_rate'], 'objectif' => 3.5, 'ecart' => round($meta['vacancy_rate'] - 3.5, 1), 'evolution_m_1' => null],
                ['indicateur' => 'Lots vacants (nb)', 'valeur' => $meta['vacant_lots_count'], 'objectif' => null, 'ecart' => null, 'evolution_m_1' => null],
                ['indicateur' => 'Duree moyenne (j)', 'valeur' => $meta['avg_days_vacant'] ?? 0, 'objectif' => 60, 'ecart' => null, 'evolution_m_1' => null],
                ['indicateur' => 'Perte totale (EUR)', 'valeur' => $meta['total_loss'], 'objectif' => null, 'ecart' => null, 'evolution_m_1' => null],
            ],
            'monthly' => array_map(static fn (array $m): array => [
                'mois' => $m['period'],
                'taux_vacance' => $m['vacancy_rate'],
                'lots_vacants' => $m['vacant_count'],
                'lots_total' => $m['total_count'],
                'objectif' => 3.5,
            ], $view['monthly']),
            'residences' => $this->residencesFromEso($vacantLots, $meta['total_lots']),
            'motifs' => $this->motifsForExport($view['charts']['motifs']),
            'by_type' => $this->byTypeForExport($view['charts']['typology']),
            'vacant_lots' => array_map(static fn (array $l): array => [
                'lot' => $l['esi'],
                'residence' => $l['eso'],
                'typologie' => $l['typo'],
                'nature' => $l['nature'],
                'agence' => $l['eso'],
                'categorie' => $l['category'] ?? 'conjoncturelle',
                'jours' => $l['jours'] ?? 0,
                'motif' => $l['motif'],
                'perte_vac' => $l['perte_vac'] ?? $l['perte_totale'],
                'perte_ind' => $l['perte_ind'] ?? 0,
                'perte_eur' => $l['perte_totale'],
                'periode' => $l['period'],
                'batiment' => $l['typo'],
                'etage' => 0,
                'type' => $l['nature'],
                'surface' => 0,
                'loyer' => $l['perte_totale'],
                'debut_vacance' => $l['period'],
                'service' => 'LOC',
            ], $vacantLots),
        ];

        if (isset($tabs['synthesis']['agency_table'])) {
            $export['agency_synthesis'] = $tabs['synthesis']['agency_table'];
        }

        if (isset($tabs['global']['charts']['split_monthly'])) {
            $export['monthly_categories'] = $tabs['global']['charts']['split_monthly'];
        }

        if (null !== $patrimoine && [] !== ($patrimoine['monthly'] ?? [])) {
            $export['patrimoine_monthly'] = $patrimoine['monthly'];
        }

        return $export;
    }

    /**
     * @param list<array<string, mixed>> $lots
     *
     * @return list<array<string, mixed>>
     */
    private function aggregateMonthly(array $lots, int $totalLots): array
    {
        $byPeriod = [];

        foreach ($lots as $lot) {
            foreach ($lot['months'] as $month) {
                $period = (string) $month['period'];

                if ('' === $period) {
                    continue;
                }

                if (!isset($byPeriod[$period])) {
                    $byPeriod[$period] = ['period' => $period, 'vacant_count' => 0, 'total_count' => $totalLots];
                }

                if (1 === (int) $month['nvac']) {
                    ++$byPeriod[$period]['vacant_count'];
                }
            }
        }

        krsort($byPeriod);
        $rows = array_values($byPeriod);
        usort($rows, static fn (array $a, array $b): int => strcmp($a['period'], $b['period']));

        return array_map(function (array $row): array {
            $rate = $row['total_count'] > 0
                ? round($row['vacant_count'] / $row['total_count'] * 100, 1)
                : 0.0;

            return [
                'period' => $row['period'],
                'label' => $this->shortPeriod($row['period']),
                'vacant_count' => $row['vacant_count'],
                'total_count' => $row['total_count'],
                'vacancy_rate' => $rate,
            ];
        }, $rows);
    }

    /**
     * @param list<array<string, mixed>> $lots
     *
     * @return list<array<string, mixed>>
     */
    private function extractVacantLots(array $lots, int $monthIndex): array
    {
        $result = [];

        foreach ($lots as $lot) {
            $month = $lot['months'][$monthIndex] ?? null;

            if (null === $month || 1 !== (int) $month['nvac']) {
                continue;
            }

            $days = VacancyWideRowParser::resolveVacancyDays((int) $month['delvac'], (int) $month['nbvac']);
            $perte = (float) $month['perte_vac'] + (float) $month['perte_ind'];
            $motif = trim((string) $month['motif']) ?: 'Non renseigne';

            $result[] = [
                'esi' => $lot['esi'],
                'typo' => $lot['typo'],
                'nature' => $lot['nature'],
                'eso' => $lot['eso'],
                'motif' => $motif,
                'category' => $this->motifClassifier->classify($motif),
                'jours' => $days,
                'perte_vac' => round((float) $month['perte_vac'], 2),
                'perte_ind' => round((float) $month['perte_ind'], 2),
                'perte_totale' => round($perte, 2),
                'period' => $month['period'],
                'nind' => (int) $month['nind'],
            ];
        }

        usort($result, static function (array $a, array $b): int {
            return ($b['jours'] ?? 0) <=> ($a['jours'] ?? 0);
        });

        return $result;
    }

    /**
     * @param list<array<string, mixed>> $vacantLots
     */
    private function averageDays(array $vacantLots): ?int
    {
        $days = array_values(array_filter(
            array_map(static fn (array $l): ?int => $l['jours'], $vacantLots),
            static fn (?int $d): bool => null !== $d,
        ));

        if ([] === $days) {
            return null;
        }

        return (int) round(array_sum($days) / \count($days));
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    private function countBy(array $items, string $field): array
    {
        $counts = [];

        foreach ($items as $item) {
            $key = trim((string) $item[$field]) ?: 'NR';
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        arsort($counts);

        return ['labels' => array_keys($counts), 'values' => array_values($counts)];
    }

    /**
     * @param list<array<string, mixed>> $lots
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    private function countAllLotsBy(array $lots, string $field): array
    {
        $counts = [];

        foreach ($lots as $lot) {
            $key = trim((string) $lot[$field]) ?: 'NR';
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        arsort($counts);

        return ['labels' => array_keys($counts), 'values' => array_values($counts)];
    }

    /**
     * @param list<array<string, mixed>> $vacantLots
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    private function durationChart(array $vacantLots): array
    {
        $withDays = array_values(array_filter(
            $vacantLots,
            static fn (array $l): bool => null !== $l['jours'],
        ));

        usort($withDays, static fn (array $a, array $b): int => $b['jours'] <=> $a['jours']);
        $top = \array_slice($withDays, 0, 8);

        return [
            'labels' => array_map(static fn (array $l): string => $l['esi'], $top),
            'values' => array_map(static fn (array $l): int => (int) $l['jours'], $top),
        ];
    }

    /**
     * @param list<array<string, mixed>> $vacantLots
     *
     * @return array{labels: list<string>, values: list<float>}
     */
    private function financialChart(array $vacantLots): array
    {
        $withLoss = array_values(array_filter(
            $vacantLots,
            static fn (array $l): bool => $l['perte_totale'] > 0,
        ));

        usort($withLoss, static fn (array $a, array $b): int => $b['perte_totale'] <=> $a['perte_totale']);

        return [
            'labels' => array_map(static fn (array $l): string => $l['esi'], $withLoss),
            'values' => array_map(static fn (array $l): float => $l['perte_totale'], $withLoss),
        ];
    }

    /**
     * @param list<array<string, mixed>> $lots
     *
     * @return list<array<string, mixed>>
     */
    private function flattenAllLots(array $lots): array
    {
        $rows = [];

        foreach ($lots as $lot) {
            $current = $lot['months'][0];
            $rows[] = [
                'esi' => $lot['esi'],
                'typo' => $lot['typo'],
                'nature' => $lot['nature'],
                'eso' => $lot['eso'],
                'nvac' => (int) $current['nvac'],
                'motif' => trim((string) $current['motif']),
                'jours' => VacancyWideRowParser::resolveVacancyDays((int) $current['delvac'], (int) $current['nbvac']),
            ];
        }

        return $rows;
    }

    /**
     * @param list<array<string, mixed>> $vacantLots
     *
     * @return list<array<string, mixed>>
     */
    private function residencesFromEso(array $vacantLots, int $totalLots): array
    {
        $byEso = [];

        foreach ($vacantLots as $lot) {
            $eso = $lot['eso'];
            $byEso[$eso]['vacant'] = ($byEso[$eso]['vacant'] ?? 0) + 1;
        }

        $allEso = [];

        foreach ($byEso as $eso => $data) {
            $allEso[] = [
                'code' => $eso,
                'nom' => $eso,
                'lots_total' => $totalLots,
                'lots_vacants' => $data['vacant'],
                'taux_vacance' => round($data['vacant'] / max(1, $totalLots) * 100, 1),
                'duree_moy_j' => 0,
            ];
        }

        usort($allEso, static fn (array $a, array $b): int => $b['lots_vacants'] <=> $a['lots_vacants']);

        return $allEso;
    }

    /**
     * @param array{labels: list<string>, values: list<int>} $chart
     *
     * @return list<array<string, mixed>>
     */
    private function motifsForExport(array $chart): array
    {
        $total = array_sum($chart['values']) ?: 1;
        $rows = [];

        foreach ($chart['labels'] as $i => $label) {
            $count = $chart['values'][$i];
            $rows[] = [
                'motif' => $label,
                'lots' => $count,
                'part_pct' => (int) round($count / $total * 100),
            ];
        }

        return $rows;
    }

    /**
     * @param array{labels: list<string>, values: list<int>} $chart
     *
     * @return list<array<string, mixed>>
     */
    private function byTypeForExport(array $chart): array
    {
        $total = array_sum($chart['values']) ?: 1;
        $rows = [];

        foreach ($chart['labels'] as $i => $label) {
            $count = $chart['values'][$i];
            $rows[] = [
                'type' => $label,
                'lots_vacants' => $count,
                'part_pct' => round($count / $total * 100, 1),
            ];
        }

        return $rows;
    }

    private function shortPeriod(string $period): string
    {
        if (preg_match('/(\d{2})-(\d{4})/', $period, $m)) {
            return (self::MONTH_LABELS[$m[1]] ?? $m[1]).' '.substr($m[2], 2);
        }

        return $period;
    }

    private function formatPeriodLabel(string $period): string
    {
        return '' !== $period ? 'Mois de reference : '.$this->shortPeriod($period) : '12 derniers mois';
    }

    private function fmtPercent(float $value): string
    {
        return str_replace('.', ',', (string) $value).' %';
    }

    private function fmtDeltaPt(float $delta): string
    {
        $sign = $delta > 0 ? '+' : '';

        return $sign.str_replace('.', ',', (string) round($delta, 1)).' pt';
    }

    private function fmtDeltaCount(int $delta): string
    {
        if (0 === $delta) {
            return '=';
        }

        return ($delta > 0 ? '+' : '').(string) $delta;
    }

    private function fmtEuro(float $value): string
    {
        return number_format($value, 2, ',', ' ').' €';
    }

    private function fmtInt(int $value): string
    {
        return number_format($value, 0, ',', ' ');
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyView(): array
    {
        return [
            'meta' => [
                'title' => 'Vacance du patrimoine',
                'period_label' => '12 derniers mois',
                'period_code' => '',
                'updated_at' => (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('d/m/Y'),
                'generated_at' => (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('d/m/Y H:i'),
                'total_lots' => 0,
                'vacant_lots_count' => 0,
                'vacancy_rate' => 0.0,
                'target_rate' => 3.5,
                'avg_days_vacant' => null,
                'total_loss' => 0.0,
                'source' => 'Echantillon indisponible',
            ],
            'kpis_display' => [],
            'charts' => [
                'trend' => ['labels' => [], 'vacancy_count' => [], 'vacancy_rate' => []],
                'motifs' => ['labels' => [], 'values' => []],
                'typology' => ['labels' => [], 'values' => []],
                'sector' => ['labels' => [], 'values' => []],
                'nature' => ['labels' => [], 'values' => []],
                'duration' => ['labels' => [], 'values' => []],
                'financial' => ['labels' => [], 'values' => []],
                'typology_all' => ['labels' => [], 'values' => []],
            ],
            'monthly' => [],
            'table' => [],
            'vacant_lots' => [],
            'all_lots' => [],
            'tabs' => $this->tabBuilder->build([], [
                'meta' => [
                    'title' => 'Vacance du patrimoine',
                    'period_label' => '12 derniers mois',
                    'total_lots' => 0,
                    'vacant_lots_count' => 0,
                    'vacancy_rate' => 0.0,
                    'total_loss' => 0.0,
                ],
                'vacant_lots' => [],
                'charts' => [
                    'trend' => ['labels' => [], 'vacancy_count' => [], 'vacancy_rate' => []],
                    'typology_all' => ['labels' => [], 'values' => []],
                ],
            ]),
        ];
    }
}
