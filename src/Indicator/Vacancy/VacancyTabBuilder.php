<?php

declare(strict_types=1);

namespace App\Indicator\Vacancy;

/**
 * Organise les donnees vacance en onglets (Global, Du jour, Structurelle, Synthese).
 */
final class VacancyTabBuilder
{
    public function __construct(
        private readonly VacancyMotifClassifier $classifier,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $lots
     * @param array<string, mixed>       $view
     *
     * @return array<string, mixed>
     */
    public function build(array $lots, array $view): array
    {
        $meta = $view['meta'];
        $totalLots = (int) $meta['total_lots'];
        $vacantLots = $view['vacant_lots'];
        $previousVacant = $this->extractVacantLots($lots, 1);
        $lotsPerEso = $this->lotsPerEso($lots);

        $conjonctLots = $this->filterByCategories($vacantLots, ['conjoncturelle']);
        $structLots = $this->filterByCategories($vacantLots, ['structurelle', 'demolition']);
        $structHorsDemol = $this->filterByCategories($vacantLots, ['structurelle']);
        $demolLots = $this->filterByCategories($vacantLots, ['demolition']);

        $prevConjonct = \count($this->filterByCategories($previousVacant, ['conjoncturelle']));
        $prevStruct = \count($this->filterByCategories($previousVacant, ['structurelle', 'demolition']));
        $prevDemol = \count($this->filterByCategories($previousVacant, ['demolition']));

        $conjonctCount = \count($conjonctLots);
        $structCount = \count($structLots);
        $demolCount = \count($demolLots);
        $vacantCount = (int) $meta['vacant_lots_count'];

        $conjonctRate = $totalLots > 0 ? round($conjonctCount / $totalLots * 100, 2) : 0.0;
        $structRate = $totalLots > 0 ? round($structCount / $totalLots * 100, 2) : 0.0;
        $prevConjonctRate = $totalLots > 0 ? round($prevConjonct / $totalLots * 100, 2) : 0.0;

        $lossConjonct = array_sum(array_map(static fn (array $l): float => $l['perte_totale'], $conjonctLots));
        $lossStruct = array_sum(array_map(static fn (array $l): float => $l['perte_totale'], $structLots));
        $lossTotal = (float) $meta['total_loss'];

        $monthlySplit = $view['monthly_split'] ?? $this->monthlySplitChart($lots);
        $monthlyConjonct = $this->monthlyCategoryTrend($lots, 'conjoncturelle');
        $patrimoine = $view['patrimoine'] ?? null;
        $agencyOracle = $this->mapAgencySynthesis($view['agency_synthesis'] ?? null);
        $typologyAll = $view['charts']['typology_all'] ?? ['labels' => [], 'values' => []];

        $globalKpis = ([] !== ($patrimoine['kpis'] ?? []))
            ? $patrimoine['kpis']
            : [
                $this->kpi('Parc perimetre', (string) $totalLots, 'lots suivis', '', 'brand'),
                $this->kpi('Lots vacants', (string) $vacantCount, $meta['period_label'], $this->deltaCount($vacantCount - \count($previousVacant)), $vacantCount <= \count($previousVacant) ? 'ok' : 'warn'),
                $this->kpi('Taux de vacance', $this->pct($meta['vacancy_rate']), 'objectif 3,5 %', '', 'brand'),
                $this->kpi('Perte financiere', $this->euro($lossTotal), 'PERTEVAC + PERTIND', '', 'warn'),
            ];

        $globalCharts = [
            'split_monthly' => $monthlySplit,
            'typology_all' => $typologyAll,
        ];

        if (null !== $patrimoine && [] !== ($patrimoine['charts']['patrimoine_compare']['labels'] ?? [])) {
            $globalCharts['patrimoine_compare'] = $patrimoine['charts']['patrimoine_compare'];
            $globalCharts['patrimoine_evolution'] = $patrimoine['charts']['patrimoine_evolution'];
        } else {
            $globalCharts['trend'] = $view['charts']['trend'];
        }

        return [
            'global' => [
                'title' => 'Patrimoine logements',
                'description' => 'Evolution du parc et comparaison mensuelle (requete patrimoine)',
                'kpis' => $globalKpis,
                'comment' => $patrimoine['comment'] ?? '',
                'variation' => $patrimoine['variation'] ?? null,
                'charts' => $globalCharts,
            ],
            'current' => [
                'title' => 'Vacance du jour',
                'description' => 'Situation au mois de reference — vacance conjoncturelle',
                'kpis' => [
                    $this->kpiCard('Lots vacants', (string) $vacantCount, $this->deltaCount($vacantCount - \count($previousVacant)).' vs M-1', 'teal'),
                    $this->kpiCard('Taux vacance', $this->pct($meta['vacancy_rate']), 'objectif 3,5 %', 'gold'),
                    $this->kpiCard('Vac. conjoncturelle', (string) $conjonctCount, $this->deltaCount($conjonctCount - $prevConjonct).' vs M-1', 'cyan'),
                    $this->kpiCard('Tx vac. conjonct.', $this->pct($conjonctRate), $this->deltaPt($conjonctRate - $prevConjonctRate).' vs M-1', 'green'),
                ],
                'charts' => [
                    'duration_buckets' => $this->durationBuckets($conjonctLots),
                    'trend_conjonct' => $monthlyConjonct,
                    'motifs' => $this->countBy($conjonctLots, 'motif'),
                    'sector' => $this->countBy($conjonctLots, 'eso'),
                ],
                'lots_export' => $this->lotsExportMeta($conjonctLots, 'conjoncturelle', 'Lots vacants conjoncturels'),
            ],
            'structural' => [
                'title' => 'Vacance structurelle',
                'description' => 'Lots hors rotation locative (demolition, vente, sinistre…)',
                'kpis' => [
                    $this->kpiCard('Vac. structurelle', (string) $structCount, $this->deltaCount($structCount - $prevStruct).' vs M-1', 'green'),
                    $this->kpiCard('Tx vac. struct.', $this->pct($structRate), '', 'teal'),
                    $this->kpiCard('Dont demolition', (string) $demolCount, $this->deltaCount($demolCount - $prevDemol).' vs M-1', 'gold'),
                    $this->kpiCard('Hors demolition', (string) \count($structHorsDemol), 'repartition ci-dessous', 'cyan'),
                ],
                'charts' => [
                    'motifs_pie' => $this->countBy($structHorsDemol, 'motif'),
                    'trend_struct' => $this->monthlyCategoryTrend($lots, 'structurelle'),
                    'demolition_trend' => $this->monthlyCategoryTrend($lots, 'demolition'),
                ],
                'lots_export' => $this->lotsExportMeta($structLots, 'structurelle', 'Lots vacants structurels'),
            ],
            'synthesis' => [
                'title' => 'Synthese',
                'description' => 'Consolide par agence (ESO) et vacance financiere',
                'kpis' => [
                    $this->kpi('Perte globale', $this->euro($lossTotal), $this->pctOfRent($lossTotal, $lossTotal), '', 'warn'),
                    $this->kpi('Perte conjonct.', $this->euro($lossConjonct), $this->pctOfRent($lossConjonct, $lossTotal), '', 'brand'),
                    $this->kpi('Perte struct.', $this->euro($lossStruct), $this->pctOfRent($lossStruct, $lossTotal), '', 'brand'),
                    $this->kpi('Agences', (string) \count($lotsPerEso), 'perimetre echantillon', '', 'brand'),
                ],
                'agency_table' => $agencyOracle ?? $this->agencyTable($lots, $lotsPerEso, 0, 1),
                'charts' => [
                    'monthly_split' => $monthlySplit,
                    'financial_global' => [
                        'labels' => ['Structurelle', 'Conjoncturelle', 'Globale'],
                        'values' => [round($lossStruct, 0), round($lossConjonct, 0), round($lossTotal, 0)],
                    ],
                    'financial_agency' => $this->financialByAgency($conjonctLots),
                    'trend_financial' => $this->monthlyFinancialTrend($lots, 'conjoncturelle'),
                ],
                'comments' => $this->buildComments($vacantCount, \count($previousVacant), $conjonctCount, $prevConjonct, $structCount, $prevStruct, $demolCount),
                'lots_export' => $this->lotsExportMeta($vacantLots, 'all', 'Tous les lots vacants (mois courant)'),
            ],
        ];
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

            $motif = trim((string) $month['motif']) ?: 'Non renseigne';

            $result[] = [
                'esi' => $lot['esi'],
                'typo' => $lot['typo'],
                'nature' => $lot['nature'],
                'eso' => $lot['eso'],
                'motif' => $motif,
                'category' => $this->classifier->classify($motif),
                'jours' => VacancyWideRowParser::resolveVacancyDays((int) $month['delvac'], (int) $month['nbvac']),
                'perte_totale' => round((float) $month['perte_vac'] + (float) $month['perte_ind'], 2),
            ];
        }

        return $result;
    }

    /**
     * @param list<array<string, mixed>> $lots
     * @param list<string>             $categories
     *
     * @return list<array<string, mixed>>
     */
    private function filterByCategories(array $lots, array $categories): array
    {
        return array_values(array_filter(
            $lots,
            static fn (array $l): bool => \in_array($l['category'] ?? 'conjoncturelle', $categories, true),
        ));
    }

    /**
     * @param list<array<string, mixed>> $lots
     *
     * @return array<string, int>
     */
    private function lotsPerEso(array $lots): array
    {
        $counts = [];

        foreach ($lots as $lot) {
            $eso = (string) $lot['eso'];
            $counts[$eso] = ($counts[$eso] ?? 0) + 1;
        }

        ksort($counts);

        return $counts;
    }

    /**
     * @param list<array<string, mixed>> $lots
     *
     * @return array{labels: list<string>, conjoncturelle: list<int>, structurelle: list<int>, demolition: list<int>}
     */
    private function monthlySplitChart(array $lots): array
    {
        $byPeriod = [];

        foreach ($lots as $lot) {
            foreach ($lot['months'] as $month) {
                $period = (string) $month['period'];

                if ('' === $period || 1 !== (int) $month['nvac']) {
                    continue;
                }

                if (!isset($byPeriod[$period])) {
                    $byPeriod[$period] = [
                        'conjoncturelle' => 0,
                        'structurelle' => 0,
                        'demolition' => 0,
                    ];
                }

                $cat = $this->classifier->classify((string) $month['motif']);
                ++$byPeriod[$period][$cat];
            }
        }

        ksort($byPeriod);

        $labels = [];
        $conjonct = [];
        $struct = [];
        $demol = [];

        foreach ($byPeriod as $period => $data) {
            $labels[] = $this->shortPeriod($period);
            $conjonct[] = $data['conjoncturelle'];
            $struct[] = $data['structurelle'] + $data['demolition'];
            $demol[] = $data['demolition'];
        }

        return [
            'labels' => $labels,
            'conjoncturelle' => $conjonct,
            'structurelle' => $struct,
            'demolition' => $demol,
        ];
    }

    /**
     * @param list<array<string, mixed>> $lots
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    private function monthlyCategoryTrend(array $lots, string $series): array
    {
        $split = $this->monthlySplitChart($lots);

        $values = match ($series) {
            'conjoncturelle' => $split['conjoncturelle'],
            'demolition' => $split['demolition'],
            default => $split['structurelle'],
        };

        return ['labels' => $split['labels'], 'values' => $values];
    }

    /**
     * @param list<array<string, mixed>> $conjonctLots
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    private function durationBuckets(array $conjonctLots): array
    {
        $buckets = [
            '< 90 j' => 0,
            '90 a 180 j' => 0,
            '180 a 365 j' => 0,
            '> 365 j' => 0,
        ];

        foreach ($conjonctLots as $lot) {
            $days = $lot['jours'] ?? null;

            if (null === $days) {
                continue;
            }

            if ($days < 90) {
                ++$buckets['< 90 j'];
            } elseif ($days <= 180) {
                ++$buckets['90 a 180 j'];
            } elseif ($days <= 365) {
                ++$buckets['180 a 365 j'];
            } else {
                ++$buckets['> 365 j'];
            }
        }

        return ['labels' => array_keys($buckets), 'values' => array_values($buckets)];
    }

    /**
     * @param list<array<string, mixed>> $lots
     * @param array<string, int>         $lotsPerEso
     *
     * @return list<array<string, mixed>>
     */
    private function agencyTable(array $lots, array $lotsPerEso, int $monthIndex, int $prevIndex): array
    {
        $current = $this->vacantByEso($lots, $monthIndex);
        $previous = $this->vacantByEso($lots, $prevIndex);
        $rows = [];

        foreach ($lotsPerEso as $eso => $total) {
            $cur = $current[$eso] ?? ['total' => 0, 'conjoncturelle' => 0, 'structurelle' => 0];
            $prev = $previous[$eso] ?? ['total' => 0, 'conjoncturelle' => 0, 'structurelle' => 0];
            $structCur = $cur['structurelle'] + ($cur['demolition'] ?? 0);

            $rows[] = [
                'agence' => $eso,
                'total_count' => $cur['total'],
                'total_rate' => $total > 0 ? round($cur['total'] / $total * 100, 2) : 0.0,
                'total_var' => $cur['total'] - $prev['total'],
                'conjonct_count' => $cur['conjoncturelle'],
                'conjonct_rate' => $total > 0 ? round($cur['conjoncturelle'] / $total * 100, 2) : 0.0,
                'conjonct_var' => $cur['conjoncturelle'] - $prev['conjoncturelle'],
                'struct_count' => $structCur,
                'struct_rate' => $total > 0 ? round($structCur / $total * 100, 2) : 0.0,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => $b['total_count'] <=> $a['total_count']);

        return $rows;
    }

    /**
     * @param list<array<string, mixed>> $lots
     *
     * @return array<string, array<string, int>>
     */
    private function vacantByEso(array $lots, int $monthIndex): array
    {
        $byEso = [];

        foreach ($lots as $lot) {
            $month = $lot['months'][$monthIndex] ?? null;

            if (null === $month || 1 !== (int) $month['nvac']) {
                continue;
            }

            $eso = (string) $lot['eso'];
            $cat = $this->classifier->classify((string) $month['motif']);

            if (!isset($byEso[$eso])) {
                $byEso[$eso] = ['total' => 0, 'conjoncturelle' => 0, 'structurelle' => 0, 'demolition' => 0];
            }

            ++$byEso[$eso]['total'];
            ++$byEso[$eso][$cat];
        }

        return $byEso;
    }

    /**
     * @param list<array<string, mixed>> $conjonctLots
     *
     * @return array{labels: list<string>, values: list<float>}
     */
    private function financialByAgency(array $conjonctLots): array
    {
        $byEso = [];

        foreach ($conjonctLots as $lot) {
            $eso = (string) $lot['eso'];
            $byEso[$eso] = ($byEso[$eso] ?? 0.0) + $lot['perte_totale'];
        }

        arsort($byEso);

        return ['labels' => array_keys($byEso), 'values' => array_values($byEso)];
    }

    /**
     * @param list<array<string, mixed>> $lots
     *
     * @return array{labels: list<string>, values: list<float>}
     */
    private function monthlyFinancialTrend(array $lots, string $category): array
    {
        $byPeriod = [];

        foreach ($lots as $lot) {
            foreach ($lot['months'] as $month) {
                $period = (string) $month['period'];

                if ('' === $period || 1 !== (int) $month['nvac']) {
                    continue;
                }

                if ($this->classifier->classify((string) $month['motif']) !== $category) {
                    continue;
                }

                $byPeriod[$period] = ($byPeriod[$period] ?? 0.0)
                    + (float) $month['perte_vac'] + (float) $month['perte_ind'];
            }
        }

        ksort($byPeriod);

        return [
            'labels' => array_map($this->shortPeriod(...), array_keys($byPeriod)),
            'values' => array_map(static fn (float $v): float => round($v, 0), array_values($byPeriod)),
        ];
    }

    /**
     * @param list<array<string, mixed>> $lots
     *
     * @return array{title: string, count: int, category: string}
     */
    private function lotsExportMeta(array $lots, string $category, string $title): array
    {
        return [
            'title' => $title,
            'count' => \count($lots),
            'category' => $category,
        ];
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
     * @return list<string>
     */
    private function buildComments(
        int $vacant,
        int $prevVacant,
        int $conjonct,
        int $prevConjonct,
        int $struct,
        int $prevStruct,
        int $demol,
    ): array {
        $comments = [];

        $comments[] = \sprintf(
            'Vacance totale : %d lot(s) (%s vs mois precedent).',
            $vacant,
            $this->deltaCount($vacant - $prevVacant),
        );
        $comments[] = \sprintf(
            'Vacance conjoncturelle : %d (%s vs M-1).',
            $conjonct,
            $this->deltaCount($conjonct - $prevConjonct),
        );
        $comments[] = \sprintf(
            'Vacance structurelle : %d (%s vs M-1), dont %d pour demolition.',
            $struct,
            $this->deltaCount($struct - $prevStruct),
            $demol,
        );

        return $comments;
    }

    private function kpi(string $label, string $value, string $hint, string $delta, string $trend): array
    {
        $tone = match ($trend) {
            'ok' => 'emerald',
            'warn' => 'amber',
            'alert' => 'coral',
            default => 'blue',
        };

        return compact('label', 'value', 'hint', 'delta', 'trend', 'tone');
    }

    private function kpiCard(string $label, string $value, string $hint, string $tone): array
    {
        $tone = match ($tone) {
            'teal' => 'blue',
            'gold' => 'amber',
            'cyan' => 'sky',
            'green' => 'emerald',
            default => $tone,
        };

        return ['label' => $label, 'value' => $value, 'hint' => $hint, 'tone' => $tone];
    }

    private function pct(float $value): string
    {
        return str_replace('.', ',', (string) $value).' %';
    }

    private function euro(float $value): string
    {
        return number_format($value, 0, ',', ' ').' €';
    }

    private function deltaCount(int $delta): string
    {
        if (0 === $delta) {
            return '=';
        }

        return ($delta > 0 ? '+' : '').(string) $delta;
    }

    private function deltaPt(float $delta): string
    {
        $sign = $delta > 0 ? '+' : '';

        return $sign.str_replace('.', ',', (string) round($delta, 2)).' pt';
    }

    private function pctOfRent(float $part, float $total): string
    {
        if ($total <= 0) {
            return '';
        }

        return round($part / $total * 100, 1).'% du total';
    }

    /**
     * @param list<array<string, mixed>>|null $rows
     *
     * @return list<array<string, mixed>>|null
     */
    private function mapAgencySynthesis(?array $rows): ?array
    {
        if (null === $rows || [] === $rows) {
            return null;
        }

        $mapped = [];

        foreach ($rows as $row) {
            $normalized = [];

            foreach ($row as $key => $value) {
                $normalized[strtolower((string) $key)] = $value;
            }

            $perimeter = (int) ($normalized['lots_perimetre'] ?? 0);
            $vacants = (int) ($normalized['vacants_courant'] ?? 0);
            $vacantsM1 = (int) ($normalized['vacants_m_1'] ?? 0);
            $conjonct = (int) ($normalized['conjonct_courant'] ?? 0);
            $conjonctM1 = (int) ($normalized['conjonct_m_1'] ?? 0);
            $struct = (int) ($normalized['struct_courant'] ?? 0);

            $mapped[] = [
                'agence' => (string) ($normalized['agence'] ?? ''),
                'total_count' => $vacants,
                'total_rate' => $perimeter > 0 ? round($vacants / $perimeter * 100, 2) : 0.0,
                'total_var' => $vacants - $vacantsM1,
                'conjonct_count' => $conjonct,
                'conjonct_rate' => $perimeter > 0 ? round($conjonct / $perimeter * 100, 2) : 0.0,
                'conjonct_var' => $conjonct - $conjonctM1,
                'struct_count' => $struct,
                'struct_rate' => $perimeter > 0 ? round($struct / $perimeter * 100, 2) : 0.0,
            ];
        }

        return $mapped;
    }

    private function shortPeriod(string $period): string
    {
        static $months = [
            '01' => 'Jan', '02' => 'Fev', '03' => 'Mar', '04' => 'Avr',
            '05' => 'Mai', '06' => 'Juin', '07' => 'Juil', '08' => 'Aou',
            '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec',
        ];

        if (preg_match('/(\d{2})-(\d{4})/', $period, $m)) {
            return ($months[$m[1]] ?? $m[1]).' '.substr($m[2], 2);
        }

        return $period;
    }
}
