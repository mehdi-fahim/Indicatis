<?php

declare(strict_types=1);

namespace App\Indicator\Export;

/**
 * Genere un export CSV multi-sections (UTF-8 BOM, separateur point-virgule).
 */
final class VacancyCsvExporter
{
    /**
     * @param array<string, mixed> $data
     */
    public function export(array $data, string $scopeDescription, string $userName): string
    {
        $lines = [];
        $meta = $data['meta'];

        $this->section($lines, 'SYNTHESE', [
            ['Champ', 'Valeur'],
            ['Indicateur', $meta['title']],
            ['Periode', $meta['period_label']],
            ['Date MAJ donnees', $meta['updated_at']],
            ['Date export', $meta['generated_at']],
            ['Utilisateur', $userName],
            ['Perimetre', $scopeDescription],
            ['Source', (string) ($meta['source'] ?? '')],
            ['Lots total', (string) $meta['total_lots']],
            ['Lots perimetre', (string) ($meta['lots_perimetre'] ?? $meta['total_lots'])],
            ['Lots vacants', (string) $meta['vacant_lots_count']],
            ['Taux vacance (%)', $this->num($meta['vacancy_rate'])],
            ['Objectif (%)', $this->num($meta['target_rate'])],
            ['Duree moyenne (j)', (string) ($meta['avg_days_vacant'] ?? '')],
            ['Perte totale (EUR)', $this->num($meta['total_loss'] ?? 0)],
        ]);

        $this->exportTabKpis($lines, $data);
        $this->exportPatrimoine($lines, $data);
        $this->exportMonthlyCategories($lines, $data);
        $this->exportAgencySynthesis($lines, $data);
        $this->exportTabCharts($lines, $data);

        $kpiRows = [['Indicateur', 'Valeur', 'Objectif', 'Ecart', 'Evolution M-1']];
        foreach ($data['kpis'] as $kpi) {
            $kpiRows[] = [
                $kpi['indicateur'],
                $this->num($kpi['valeur']),
                null !== $kpi['objectif'] ? $this->num($kpi['objectif']) : '',
                null !== $kpi['ecart'] ? $this->num($kpi['ecart']) : '',
                null !== $kpi['evolution_m_1'] ? $this->num($kpi['evolution_m_1']) : '',
            ];
        }
        $this->section($lines, 'INDICATEURS_cles', $kpiRows);

        $monthlyRows = [['Mois', 'Taux vacance (%)', 'Lots vacants', 'Lots total', 'Objectif (%)']];
        foreach ($data['monthly'] as $row) {
            $monthlyRows[] = [
                $row['mois'],
                $this->num($row['taux_vacance']),
                (string) $row['lots_vacants'],
                (string) $row['lots_total'],
                $this->num($row['objectif']),
            ];
        }
        $this->section($lines, 'EVOLUTION_MENSUELLE', $monthlyRows);

        $resRows = [['Code', 'Residence', 'Lots total', 'Lots vacants', 'Taux vacance (%)', 'Duree moy. (j)']];
        foreach ($data['residences'] as $row) {
            $resRows[] = [
                $row['code'],
                $row['nom'],
                (string) $row['lots_total'],
                (string) $row['lots_vacants'],
                $this->num($row['taux_vacance']),
                (string) $row['duree_moy_j'],
            ];
        }
        $this->section($lines, 'VACANCE_PAR_RESIDENCE', $resRows);

        $motifRows = [['Motif', 'Lots vacants', 'Part (%)']];
        foreach ($data['motifs'] as $row) {
            $motifRows[] = [$row['motif'], (string) $row['lots'], $this->num($row['part_pct'])];
        }
        $this->section($lines, 'REPARTITION_MOTIFS', $motifRows);

        $typeRows = [['Type logement', 'Lots vacants', 'Part (%)']];
        foreach ($data['by_type'] as $row) {
            $typeRows[] = [$row['type'], (string) $row['lots_vacants'], $this->num($row['part_pct'])];
        }
        $this->section($lines, 'VACANCE_PAR_TYPE', $typeRows);

        $lotRows = [[
            'Lot', 'Agence', 'Typologie', 'Nature', 'Categorie', 'Jours vacants', 'Motif', 'Perte (EUR)', 'Periode',
        ]];
        foreach ($data['vacant_lots'] as $row) {
            $lotRows[] = [
                $row['lot'],
                $row['agence'] ?? $row['residence'] ?? '',
                $row['typologie'] ?? $row['batiment'] ?? '',
                $row['nature'] ?? $row['type'] ?? '',
                $row['categorie'] ?? '',
                (string) ($row['jours'] ?? 0),
                $row['motif'],
                $this->num($row['perte_eur'] ?? $row['loyer'] ?? 0),
                $row['periode'] ?? $row['debut_vacance'] ?? '',
            ];
        }
        $this->section($lines, 'DETAIL_LOTS_VACANTS', $lotRows);

        return "\xEF\xBB\xBF".implode("\r\n", $lines);
    }

    /**
     * Export CSV dedie a la liste des lots vacants (filtre categorie optionnel).
     *
     * @param array<string, mixed> $data
     */
    public function exportVacantLots(array $data, string $scopeDescription, string $userName, string $category = 'all'): string
    {
        $meta = $data['meta'];
        $lots = $this->filterVacantLots($data['vacant_lots'], $category);
        $categoryLabel = $this->categoryLabel($category);

        $lines = [];
        $this->section($lines, 'META_EXPORT', [
            ['Champ', 'Valeur'],
            ['Indicateur', 'Liste des lots vacants'],
            ['Categorie', $categoryLabel],
            ['Periode', $meta['period_label']],
            ['Date MAJ donnees', $meta['updated_at']],
            ['Date export', $meta['generated_at']],
            ['Utilisateur', $userName],
            ['Perimetre', $scopeDescription],
            ['Nombre de lots', (string) \count($lots)],
        ]);

        $lotRows = [[
            'Lot (ESI)', 'Agence (ESO)', 'Typologie', 'Nature', 'Categorie vacance',
            'Jours vacants', 'Motif', 'Perte vacance (EUR)', 'Perte indemnite (EUR)', 'Perte totale (EUR)', 'Periode',
        ]];

        foreach ($lots as $row) {
            $perteVac = (float) ($row['perte_vac'] ?? $row['perte_eur'] ?? $row['loyer'] ?? 0);
            $perteInd = (float) ($row['perte_ind'] ?? 0);
            $perteTot = (float) ($row['perte_eur'] ?? $row['loyer'] ?? $perteVac + $perteInd);

            $lotRows[] = [
                $row['lot'],
                $row['agence'] ?? $row['residence'] ?? '',
                $row['typologie'] ?? $row['batiment'] ?? '',
                $row['nature'] ?? $row['type'] ?? '',
                $row['categorie'] ?? '',
                (string) ($row['jours'] ?? 0),
                $row['motif'],
                $this->num($perteVac),
                $this->num($perteInd),
                $this->num($perteTot),
                $row['periode'] ?? $row['debut_vacance'] ?? '',
            ];
        }

        $this->section($lines, 'LOTS_VACANTS', $lotRows);

        return "\xEF\xBB\xBF".implode("\r\n", $lines);
    }

    /**
     * @param list<array<string, mixed>> $lots
     *
     * @return list<array<string, mixed>>
     */
    private function filterVacantLots(array $lots, string $category): array
    {
        if ('all' === $category) {
            return $lots;
        }

        if ('structurelle' === $category) {
            return array_values(array_filter(
                $lots,
                static fn (array $lot): bool => \in_array($lot['categorie'] ?? '', ['structurelle', 'demolition'], true),
            ));
        }

        return array_values(array_filter(
            $lots,
            static fn (array $lot): bool => ($lot['categorie'] ?? '') === $category,
        ));
    }

    private function categoryLabel(string $category): string
    {
        return match ($category) {
            'conjoncturelle' => 'Vacance conjoncturelle',
            'structurelle' => 'Vacance structurelle (hors et avec demolition)',
            'demolition' => 'Demolition',
            default => 'Tous les lots vacants',
        };
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>         $lines
     */
    private function exportTabKpis(array &$lines, array $data): void
    {
        $tabs = $data['tabs'] ?? [];

        foreach ($tabs as $tabId => $tab) {
            if (!\is_array($tab) || !isset($tab['kpis'])) {
                continue;
            }

            $rows = [['Indicateur', 'Valeur', 'Detail', 'Variation', 'Tendance']];

            foreach ($tab['kpis'] as $kpi) {
                $rows[] = [
                    (string) ($kpi['label'] ?? ''),
                    (string) ($kpi['value'] ?? ''),
                    (string) ($kpi['hint'] ?? ''),
                    (string) ($kpi['delta'] ?? ''),
                    (string) ($kpi['tone'] ?? $kpi['trend'] ?? ''),
                ];
            }

            $this->section($lines, 'ONGLET_'.strtoupper((string) $tabId).'_KPI', $rows);
        }
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>         $lines
     */
    private function exportPatrimoine(array &$lines, array $data): void
    {
        $monthly = $data['patrimoine_monthly'] ?? null;

        if (!\is_array($monthly) || [] === $monthly) {
            return;
        }

        $rows = [['Periode', 'Patrimoine total', 'Logements occupes', 'Lots vacants', 'Taux vacance (%)']];

        foreach ($monthly as $row) {
            $rows[] = [
                (string) ($row['periode'] ?? $row['period'] ?? ''),
                (string) ($row['total_logements'] ?? $row['total'] ?? ''),
                (string) ($row['logements_occupes'] ?? $row['occupes'] ?? ''),
                (string) ($row['lots_vacants'] ?? $row['vacants'] ?? ''),
                $this->num($row['taux_vacance'] ?? $row['rate'] ?? 0),
            ];
        }

        $this->section($lines, 'PATRIMOINE_MENSUEL', $rows);
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>         $lines
     */
    private function exportMonthlyCategories(array &$lines, array $data): void
    {
        $split = $data['monthly_categories'] ?? null;

        if (!\is_array($split) || [] === ($split['labels'] ?? [])) {
            return;
        }

        $rows = [['Mois', 'Conjoncturelle', 'Structurelle', 'Demolition']];

        foreach ($split['labels'] as $i => $label) {
            $rows[] = [
                (string) $label,
                (string) ($split['conjoncturelle'][$i] ?? 0),
                (string) ($split['structurelle'][$i] ?? 0),
                (string) ($split['demolition'][$i] ?? 0),
            ];
        }

        $this->section($lines, 'REPARTITION_MENSUELLE_CATEGORIES', $rows);
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>         $lines
     */
    private function exportAgencySynthesis(array &$lines, array $data): void
    {
        $agencies = $data['agency_synthesis'] ?? null;

        if (!\is_array($agencies) || [] === $agencies) {
            return;
        }

        $rows = [[
            'Agence', 'Vac. totale (nb)', 'Vac. totale (%)', 'Var. totale',
            'Vac. conjonct. (nb)', 'Vac. conjonct. (%)', 'Var. conjonct.',
            'Vac. struct. (nb)', 'Vac. struct. (%)',
        ]];

        foreach ($agencies as $row) {
            $rows[] = [
                (string) ($row['agence'] ?? ''),
                (string) ($row['total_count'] ?? 0),
                $this->num($row['total_rate'] ?? 0),
                (string) ($row['total_var'] ?? 0),
                (string) ($row['conjonct_count'] ?? 0),
                $this->num($row['conjonct_rate'] ?? 0),
                (string) ($row['conjonct_var'] ?? 0),
                (string) ($row['struct_count'] ?? 0),
                $this->num($row['struct_rate'] ?? 0),
            ];
        }

        $this->section($lines, 'SYNTHESE_AGENCES', $rows);
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>         $lines
     */
    private function exportTabCharts(array &$lines, array $data): void
    {
        $tabs = $data['tabs'] ?? [];

        foreach ($tabs as $tabId => $tab) {
            if (!\is_array($tab)) {
                continue;
            }

            foreach ($tab['charts'] ?? [] as $chartName => $chartData) {
                if (!\is_array($chartData)) {
                    continue;
                }

                $rows = $this->chartToRows($chartData);

                if ([] === $rows) {
                    continue;
                }

                $this->section($lines, 'GRAPHIQUE_'.strtoupper((string) $tabId).'_'.strtoupper((string) $chartName), $rows);
            }
        }
    }

    /**
     * @param array<string, mixed> $chart
     *
     * @return list<list<string>>
     */
    private function chartToRows(array $chart): array
    {
        $labels = $chart['labels'] ?? [];

        if ([] === $labels) {
            return [];
        }

        if (isset($chart['conjoncturelle'])) {
            $rows = [['Mois', 'Conjoncturelle', 'Structurelle', 'Demolition']];
            foreach ($labels as $i => $label) {
                $rows[] = [
                    (string) $label,
                    (string) ($chart['conjoncturelle'][$i] ?? 0),
                    (string) ($chart['structurelle'][$i] ?? 0),
                    (string) ($chart['demolition'][$i] ?? 0),
                ];
            }

            return $rows;
        }

        if (isset($chart['total']) && isset($chart['occupes'])) {
            $rows = [['Mois', 'Patrimoine total', 'Logements occupes', 'Lots vacants']];
            foreach ($labels as $i => $label) {
                $rows[] = [
                    (string) $label,
                    (string) ($chart['total'][$i] ?? 0),
                    (string) ($chart['occupes'][$i] ?? 0),
                    (string) ($chart['vacants'][$i] ?? 0),
                ];
            }

            return $rows;
        }

        if (isset($chart['vacancy_count'])) {
            $rows = [['Mois', 'Lots vacants', 'Taux vacance (%)']];
            foreach ($labels as $i => $label) {
                $rows[] = [
                    (string) $label,
                    (string) ($chart['vacancy_count'][$i] ?? 0),
                    $this->num($chart['vacancy_rate'][$i] ?? 0),
                ];
            }

            return $rows;
        }

        if (isset($chart['values'])) {
            $rows = [['Libelle', 'Valeur']];
            foreach ($labels as $i => $label) {
                $rows[] = [(string) $label, $this->num($chart['values'][$i] ?? 0)];
            }

            return $rows;
        }

        return [];
    }

    /**
     * @param list<string>        $lines
     * @param list<list<string>>  $rows
     */
    private function section(array &$lines, string $title, array $rows): void
    {
        if ([] !== $lines) {
            $lines[] = '';
        }

        $lines[] = '# '.$title;

        foreach ($rows as $row) {
            $lines[] = implode(';', array_map($this->escape(...), $row));
        }
    }

    private function escape(string $value): string
    {
        if (str_contains($value, ';') || str_contains($value, '"') || str_contains($value, "\n")) {
            return '"'.str_replace('"', '""', $value).'"';
        }

        return $value;
    }

    private function num(float|int|string $value): string
    {
        if (\is_string($value)) {
            return $value;
        }

        return str_replace('.', ',', (string) $value);
    }
}
