<?php

declare(strict_types=1);

namespace App\Indicator\Demo;

/**
 * Donnees fictives pour l'indicateur vacance (page + exports complets).
 * Remplacees par Oracle lors de l'implementation reelle.
 */
final class VacancyIndicatorDemoData
{
    /**
     * Donnees affichees sur la page (extrait).
     *
     * @return array<string, mixed>
     */
    public function build(): array
    {
        $export = $this->buildExport();

        return [
            'updated_at' => $export['meta']['updated_at'],
            'period_label' => $export['meta']['period_label'],
            'kpis' => $export['kpis_display'],
            'trend' => $export['charts']['trend'],
            'zones' => $export['charts']['zones'],
            'motifs' => $export['charts']['motifs'],
            'table' => \array_slice($export['vacant_lots'], 0, 5),
        ];
    }

    /**
     * Jeu complet pour les exports CSV / PDF.
     *
     * @return array<string, mixed>
     */
    public function buildExport(): array
    {
        $monthly = $this->monthlyTrend();
        $residences = $this->residences();
        $motifs = $this->motifs();
        $vacantLots = $this->vacantLots();
        $byType = $this->summaryByType($vacantLots);

        return [
            'meta' => [
                'title' => 'Vacance du patrimoine',
                'period_label' => '12 derniers mois (Sep 2025 — Aou 2026)',
                'period_code' => '12M',
                'updated_at' => '24/08/2026',
                'generated_at' => (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('d/m/Y H:i'),
                'total_lots' => 4452,
                'vacant_lots_count' => 187,
                'vacancy_rate' => 4.2,
                'target_rate' => 3.5,
                'avg_days_vacant' => 68,
            ],
            'kpis_display' => [
                ['label' => 'Taux de vacance', 'value' => '4,2 %', 'delta' => '-0,6 pt', 'trend' => 'down', 'hint' => 'vs mois precedent'],
                ['label' => 'Lots vacants', 'value' => '187', 'delta' => '-12', 'trend' => 'down', 'hint' => 'sur 4 452 lots'],
                ['label' => 'Duree moyenne', 'value' => '68 j', 'delta' => '+4 j', 'trend' => 'up', 'hint' => 'sortie de vacance'],
                ['label' => 'Objectif annuel', 'value' => '3,5 %', 'delta' => 'Ecart +0,7 pt', 'trend' => 'warn', 'hint' => 'seuil COMEX'],
            ],
            'kpis' => [
                ['indicateur' => 'Taux de vacance (%)', 'valeur' => 4.2, 'objectif' => 3.5, 'ecart' => 0.7, 'evolution_m_1' => -0.6],
                ['indicateur' => 'Lots vacants (nb)', 'valeur' => 187, 'objectif' => null, 'ecart' => null, 'evolution_m_1' => -12],
                ['indicateur' => 'Duree moyenne vacance (j)', 'valeur' => 68, 'objectif' => 60, 'ecart' => 8, 'evolution_m_1' => 4],
                ['indicateur' => 'Lots en contentieux (nb)', 'valeur' => 34, 'objectif' => null, 'ecart' => null, 'evolution_m_1' => 2],
            ],
            'monthly' => $monthly,
            'residences' => $residences,
            'motifs' => $motifs,
            'vacant_lots' => $vacantLots,
            'by_type' => $byType,
            'charts' => [
                'trend' => [
                    'labels' => array_column($monthly, 'mois_court'),
                    'vacancy_rate' => array_column($monthly, 'taux_vacance'),
                    'target' => array_fill(0, \count($monthly), 3.5),
                ],
                'zones' => [
                    'labels' => array_column(\array_slice($residences, 0, 5), 'nom'),
                    'values' => array_column(\array_slice($residences, 0, 5), 'taux_vacance'),
                ],
                'motifs' => [
                    'labels' => array_column($motifs, 'motif'),
                    'values' => array_column($motifs, 'part_pct'),
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function monthlyTrend(): array
    {
        $rows = [
            ['mois' => '2025-09', 'mois_court' => 'Sep', 'taux_vacance' => 5.1, 'lots_vacants' => 227, 'lots_total' => 4452, 'objectif' => 3.5],
            ['mois' => '2025-10', 'mois_court' => 'Oct', 'taux_vacance' => 5.0, 'lots_vacants' => 223, 'lots_total' => 4452, 'objectif' => 3.5],
            ['mois' => '2025-11', 'mois_court' => 'Nov', 'taux_vacance' => 4.9, 'lots_vacants' => 218, 'lots_total' => 4452, 'objectif' => 3.5],
            ['mois' => '2025-12', 'mois_court' => 'Dec', 'taux_vacance' => 4.8, 'lots_vacants' => 214, 'lots_total' => 4452, 'objectif' => 3.5],
            ['mois' => '2026-01', 'mois_court' => 'Jan', 'taux_vacance' => 4.7, 'lots_vacants' => 209, 'lots_total' => 4452, 'objectif' => 3.5],
            ['mois' => '2026-02', 'mois_court' => 'Fev', 'taux_vacance' => 4.6, 'lots_vacants' => 205, 'lots_total' => 4452, 'objectif' => 3.5],
            ['mois' => '2026-03', 'mois_court' => 'Mar', 'taux_vacance' => 4.5, 'lots_vacants' => 200, 'lots_total' => 4452, 'objectif' => 3.5],
            ['mois' => '2026-04', 'mois_court' => 'Avr', 'taux_vacance' => 4.4, 'lots_vacants' => 196, 'lots_total' => 4452, 'objectif' => 3.5],
            ['mois' => '2026-05', 'mois_court' => 'Mai', 'taux_vacance' => 4.3, 'lots_vacants' => 191, 'lots_total' => 4452, 'objectif' => 3.5],
            ['mois' => '2026-06', 'mois_court' => 'Juin', 'taux_vacance' => 4.3, 'lots_vacants' => 191, 'lots_total' => 4452, 'objectif' => 3.5],
            ['mois' => '2026-07', 'mois_court' => 'Juil', 'taus_vacance' => 4.2, 'lots_vacants' => 187, 'lots_total' => 4452, 'objectif' => 3.5],
            ['mois' => '2026-08', 'mois_court' => 'Aou', 'taux_vacance' => 4.2, 'lots_vacants' => 187, 'lots_total' => 4452, 'objectif' => 3.5],
        ];

        // Corriger typo
        $rows[10]['taux_vacance'] = 4.2;
        unset($rows[10]['taus_vacance']);

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function residences(): array
    {
        return [
            ['code' => 'RES001', 'nom' => 'Res. Les Oliviers', 'lots_total' => 412, 'lots_vacants' => 28, 'taux_vacance' => 6.8, 'duree_moy_j' => 82],
            ['code' => 'RES002', 'nom' => 'Res. Bellevue', 'lots_total' => 356, 'lots_vacants' => 19, 'taux_vacance' => 5.4, 'duree_moy_j' => 74],
            ['code' => 'RES003', 'nom' => 'Res. Central Park', 'lots_total' => 489, 'lots_vacants' => 24, 'taux_vacance' => 4.9, 'duree_moy_j' => 65],
            ['code' => 'RES004', 'nom' => 'Res. du Parc', 'lots_total' => 378, 'lots_vacants' => 14, 'taux_vacance' => 3.7, 'duree_moy_j' => 58],
            ['code' => 'RES005', 'nom' => 'Res. Horizon', 'lots_total' => 295, 'lots_vacants' => 9, 'taux_vacance' => 2.9, 'duree_moy_j' => 45],
            ['code' => 'RES006', 'nom' => 'Res. Les Cedres', 'lots_total' => 421, 'lots_vacants' => 22, 'taux_vacance' => 5.2, 'duree_moy_j' => 71],
            ['code' => 'RES007', 'nom' => 'Res. Atlantique', 'lots_total' => 334, 'lots_vacants' => 16, 'taux_vacance' => 4.8, 'duree_moy_j' => 63],
            ['code' => 'RES008', 'nom' => 'Res. Voltaire', 'lots_total' => 267, 'lots_vacants' => 11, 'taux_vacance' => 4.1, 'duree_moy_j' => 52],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function motifs(): array
    {
        return [
            ['motif' => 'Travaux', 'lots' => 71, 'part_pct' => 38],
            ['motif' => 'Mutation', 'lots' => 54, 'part_pct' => 29],
            ['motif' => 'Contentieux', 'lots' => 34, 'part_pct' => 18],
            ['motif' => 'Autre', 'lots' => 28, 'part_pct' => 15],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function vacantLots(): array
    {
        $lots = [
            ['lot' => 'A-204', 'residence' => 'Les Oliviers', 'batiment' => 'A', 'etage' => 2, 'type' => 'T3', 'surface' => 68.5, 'loyer' => 742.0, 'jours' => 142, 'motif' => 'Travaux', 'debut_vacance' => '04/04/2026', 'service' => 'LOC', 'agence' => '001'],
            ['lot' => 'B-118', 'residence' => 'Bellevue', 'batiment' => 'B', 'etage' => 1, 'type' => 'T2', 'surface' => 52.0, 'loyer' => 598.0, 'jours' => 118, 'motif' => 'Contentieux', 'debut_vacance' => '28/04/2026', 'service' => 'LOC', 'agence' => '001'],
            ['lot' => 'C-045', 'residence' => 'Central Park', 'batiment' => 'C', 'etage' => 4, 'type' => 'T4', 'surface' => 89.0, 'loyer' => 915.0, 'jours' => 96, 'motif' => 'Mutation', 'debut_vacance' => '20/05/2026', 'service' => 'LOC', 'agence' => '002'],
            ['lot' => 'D-312', 'residence' => 'du Parc', 'batiment' => 'D', 'etage' => 3, 'type' => 'T2', 'surface' => 48.5, 'loyer' => 545.0, 'jours' => 87, 'motif' => 'Travaux', 'debut_vacance' => '29/05/2026', 'service' => 'LOC', 'agence' => '002'],
            ['lot' => 'E-027', 'residence' => 'Horizon', 'batiment' => 'E', 'etage' => 2, 'type' => 'T1', 'surface' => 34.0, 'loyer' => 412.0, 'jours' => 74, 'motif' => 'Autre', 'debut_vacance' => '11/06/2026', 'service' => 'LOC', 'agence' => '001'],
        ];

        $extra = [
            ['F-102', 'Les Cedres', 'F', 1, 'T3', 71.0, 768.0, 132, 'Travaux', '15/04/2026', 'LOC', '003'],
            ['G-215', 'Atlantique', 'G', 2, 'T2', 54.5, 612.0, 125, 'Mutation', '22/04/2026', 'LOC', '003'],
            ['H-008', 'Voltaire', 'H', 0, 'T1', 31.5, 389.0, 119, 'Contentieux', '29/04/2026', 'LOC', '002'],
            ['A-311', 'Les Oliviers', 'A', 3, 'T4', 92.0, 948.0, 115, 'Travaux', '02/05/2026', 'LOC', '001'],
            ['B-205', 'Bellevue', 'B', 2, 'T3', 66.0, 715.0, 108, 'Mutation', '09/05/2026', 'LOC', '001'],
            ['C-122', 'Central Park', 'C', 1, 'T2', 50.0, 575.0, 102, 'Travaux', '16/05/2026', 'LOC', '002'],
            ['D-401', 'du Parc', 'D', 4, 'T5', 105.0, 1085.0, 98, 'Autre', '23/05/2026', 'LOC', '002'],
            ['E-114', 'Horizon', 'E', 1, 'T2', 47.0, 528.0, 91, 'Mutation', '30/05/2026', 'LOC', '001'],
            ['F-220', 'Les Cedres', 'F', 2, 'T4', 88.5, 902.0, 86, 'Travaux', '06/06/2026', 'LOC', '003'],
            ['G-033', 'Atlantique', 'G', 0, 'T1', 33.0, 405.0, 79, 'Contentieux', '13/06/2026', 'LOC', '003'],
            ['H-305', 'Voltaire', 'H', 3, 'T3', 69.0, 755.0, 72, 'Mutation', '20/06/2026', 'LOC', '002'],
            ['A-015', 'Les Oliviers', 'A', 0, 'T1', 35.5, 425.0, 68, 'Autre', '27/06/2026', 'LOC', '001'],
            ['B-402', 'Bellevue', 'B', 4, 'T4', 91.0, 935.0, 64, 'Travaux', '04/07/2026', 'LOC', '001'],
            ['C-208', 'Central Park', 'C', 2, 'T3', 67.5, 728.0, 61, 'Mutation', '11/07/2026', 'LOC', '002'],
            ['D-109', 'du Parc', 'D', 1, 'T2', 51.0, 562.0, 58, 'Travaux', '18/07/2026', 'LOC', '002'],
            ['E-301', 'Horizon', 'E', 3, 'T3', 70.0, 762.0, 55, 'Contentieux', '25/07/2026', 'LOC', '001'],
            ['F-018', 'Les Cedres', 'F', 0, 'T1', 32.0, 395.0, 52, 'Autre', '01/08/2026', 'LOC', '003'],
            ['G-124', 'Atlantique', 'G', 1, 'T2', 49.5, 568.0, 48, 'Mutation', '08/08/2026', 'LOC', '003'],
            ['H-216', 'Voltaire', 'H', 2, 'T3', 65.0, 698.0, 45, 'Travaux', '15/08/2026', 'LOC', '002'],
            ['A-403', 'Les Oliviers', 'A', 4, 'T5', 102.0, 1050.0, 42, 'Mutation', '22/08/2026', 'LOC', '001'],
        ];

        foreach ($extra as [$lot, $res, $bat, $etg, $type, $surf, $loyer, $jours, $motif, $debut, $svc, $ag]) {
            $lots[] = [
                'lot' => $lot, 'residence' => $res, 'batiment' => $bat, 'etage' => $etg,
                'type' => $type, 'surface' => $surf, 'loyer' => $loyer, 'jours' => $jours,
                'motif' => $motif, 'debut_vacance' => $debut, 'service' => $svc, 'agence' => $ag,
            ];
        }

        usort($lots, static fn (array $a, array $b): int => $b['jours'] <=> $a['jours']);

        return $lots;
    }

    /**
     * @param list<array<string, mixed>> $vacantLots
     *
     * @return list<array<string, mixed>>
     */
    private function summaryByType(array $vacantLots): array
    {
        $counts = [];

        foreach ($vacantLots as $lot) {
            $type = (string) $lot['type'];
            $counts[$type] = ($counts[$type] ?? 0) + 1;
        }

        ksort($counts);
        $rows = [];

        foreach ($counts as $type => $count) {
            $rows[] = [
                'type' => $type,
                'lots_vacants' => $count,
                'part_pct' => round($count / \count($vacantLots) * 100, 1),
            ];
        }

        return $rows;
    }
}
