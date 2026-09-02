<?php

declare(strict_types=1);

namespace App\Indicator\Impayes;

/**
 * Onglets indicateur impayes (Global, Evolution, Synthese).
 */
final class ImpayesTabBuilder
{
    /**
     * @param array<string, mixed> $view
     *
     * @return array<string, mixed>
     */
    public function build(array $view): array
    {
        $meta = $view['meta'];
        $monthly = $view['monthly'] ?? [];
        $byGroupe = $view['by_groupe'] ?? [];
        $groupeEvolution = $view['groupe_evolution'] ?? ['labels' => [], 'groups' => [], 'default' => ''];
        $byAgency = $view['by_agency'] ?? [];

        $labels = array_column($monthly, 'label');
        $montants = array_column($monthly, 'montant');
        $plas = array_column($monthly, 'pla');

        $deltaMontant = (float) ($meta['delta_montant'] ?? 0);
        $deltaPla = (int) ($meta['delta_pla'] ?? 0);

        return [
            'global' => [
                'title' => 'Situation globale',
                'description' => 'Encours et comptes impayes au mois de reference',
                'kpis' => [
                    $this->kpi('Encours total', $this->euro((float) $meta['total_montant']), $meta['period_label'] ?? '—', $this->deltaEuro($deltaMontant), $deltaMontant <= 0 ? 'ok' : 'warn', 'coral'),
                    $this->kpi('Comptes (PLA)', $this->fmtInt((int) $meta['total_pla']), 'nombre de comptes', $this->deltaCount($deltaPla), $deltaPla <= 0 ? 'ok' : 'warn', 'brand'),
                    $this->kpi('Montant moyen / compte', $this->euro((float) $meta['avg_pla_montant']), 'encours / PLA', '', 'brand', 'violet'),
                    $this->kpi('Dossiers suivis', $this->fmtInt((int) $meta['accounts_count']), 'lignes perimetre', '', 'brand', 'sky'),
                ],
                'charts' => [
                    'trend_montant' => [
                        'labels' => $labels,
                        'values' => $montants,
                    ],
                    'groupe_evolution' => $groupeEvolution,
                    'impayes_evolution' => [
                        'labels' => $labels,
                        'montants' => $montants,
                        'plas' => $plas,
                    ],
                ],
                'variation' => [
                    'count' => $deltaPla,
                    'label' => ($deltaPla >= 0 ? '+' : '').$this->fmtInt($deltaPla).' comptes',
                    'previous_total' => (int) (($monthly[1]['pla'] ?? 0)),
                    'current_total' => (int) (($monthly[0]['pla'] ?? 0)),
                    'montant_delta' => $deltaMontant,
                ],
            ],
            'evolution' => [
                'title' => 'Evolution 12 mois',
                'description' => 'Historique mensuel des encours et comptes PLA',
                'kpis' => [
                    $this->kpi('Encours M', $this->euro((float) ($monthly[0]['montant'] ?? 0)), 'mois courant', '', 'brand', 'coral'),
                    $this->kpi('Encours M-12', $this->euro((float) ($monthly[11]['montant'] ?? 0)), 'il y a 12 mois', '', 'brand', 'violet'),
                    $this->kpi('PLA M', $this->fmtInt((int) ($monthly[0]['pla'] ?? 0)), 'mois courant', '', 'brand', 'sky'),
                    $this->kpi('PLA M-12', $this->fmtInt((int) ($monthly[11]['pla'] ?? 0)), 'il y a 12 mois', '', 'brand', 'teal'),
                ],
                'charts' => [
                    'impayes_evolution' => [
                        'labels' => $labels,
                        'montants' => $montants,
                        'plas' => $plas,
                    ],
                    'trend_montant' => [
                        'labels' => $labels,
                        'values' => $montants,
                    ],
                    'trend_pla' => [
                        'labels' => $labels,
                        'values' => $plas,
                    ],
                ],
            ],
            'synthesis' => [
                'title' => 'Synthese par agence',
                'description' => 'Repartition des encours par ESO et par groupe',
                'kpis' => [
                    $this->kpi('Agences', $this->fmtInt(\count($byAgency)), 'ESO distincts', '', 'brand', 'brand'),
                    $this->kpi('Groupes', $this->fmtInt(\count($byGroupe)), 'repartition metier', '', 'brand', 'violet'),
                    $this->kpi('Encours total', $this->euro((float) $meta['total_montant']), $meta['period_label'] ?? '', '', 'warn', 'coral'),
                    $this->kpi('Comptes PLA', $this->fmtInt((int) $meta['total_pla']), 'mois reference', '', 'brand', 'sky'),
                ],
                'agency_table' => $this->agencyTable($byAgency),
                'charts' => [
                    'agency_montant' => $this->chartFromGroups(\array_slice($byAgency, 0, 10)),
                    'groupe_evolution' => $groupeEvolution,
                ],
            ],
        ];
    }

    /**
     * @param list<array{label: string, montant: float, pla: int}> $groups
     *
     * @return array{labels: list<string>, values: list<float>}
     */
    private function chartFromGroups(array $groups): array
    {
        return [
            'labels' => array_column($groups, 'label'),
            'values' => array_map(static fn (array $g): float => (float) $g['montant'], $groups),
        ];
    }

    /**
     * @param list<array{label: string, montant: float, pla: int}> $agencies
     *
     * @return list<array<string, mixed>>
     */
    private function agencyTable(array $agencies): array
    {
        $rows = [];

        foreach ($agencies as $agency) {
            $rows[] = [
                'agency' => $agency['label'],
                'montant' => $agency['montant'],
                'pla' => $agency['pla'],
                'avg' => $agency['pla'] > 0 ? round($agency['montant'] / $agency['pla'], 2) : 0.0,
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function kpi(
        string $label,
        string $value,
        string $hint,
        string $delta,
        string $trend,
        string $tone,
    ): array {
        return [
            'label' => $label,
            'value' => $value,
            'hint' => $hint,
            'delta' => $delta,
            'trend' => $trend,
            'tone' => $tone,
        ];
    }

    private function euro(float $value): string
    {
        return number_format($value, 0, ',', ' ').' €';
    }

    private function fmtInt(int $value): string
    {
        return number_format($value, 0, ',', ' ');
    }

    private function deltaEuro(float $delta): string
    {
        if (0.0 === $delta) {
            return '0 €';
        }

        return ($delta > 0 ? '+' : '').number_format($delta, 0, ',', ' ').' €';
    }

    private function deltaCount(int $delta): string
    {
        if (0 === $delta) {
            return '0';
        }

        return ($delta > 0 ? '+' : '').number_format($delta, 0, ',', ' ');
    }
}
