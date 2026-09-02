<?php

declare(strict_types=1);

namespace App\Indicator\Impayes;

/**
 * Parse les lignes impaye_ama_2 (12 mois en colonnes A..L) sans stocker tout en memoire.
 */
final class ImpayesWideRowParser
{
    /** @var list<string> */
    private const MONTH_SLOTS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'];

    /**
     * @return list<array<string, mixed>>
     */
    public function parse(string $content): array
    {
        $state = new ImpayesAggregationState();
        $lines = preg_split('/\r\n|\r|\n/', trim($content)) ?: [];

        if ([] === $lines) {
            return [];
        }

        $headers = str_getcsv(array_shift($lines), ';', '"', '');
        $columnIndex = $this->buildColumnIndex($headers);

        foreach ($lines as $line) {
            if ('' === trim($line)) {
                continue;
            }

            $cells = str_getcsv($line, ';', '"', '');
            $row = [];

            foreach ($columnIndex as $name => $index) {
                $row[$name] = $cells[$index] ?? '';
            }

            $this->feedRow($row, $state);
        }

        return $this->stateToAccounts($state);
    }

    /**
     * @param array<string, mixed> $row
     */
    public function feedRow(array $row, ImpayesAggregationState $state): void
    {
        $normalized = [];

        foreach ($row as $key => $value) {
            $normalized[strtoupper((string) $key)] = $value;
        }

        $bidos = trim((string) ($normalized['BIDOS_NUM'] ?? ''));

        if ('' === $bidos) {
            return;
        }

        ++$state->accountsCount;

        $groupe = trim((string) ($normalized['GROUPE'] ?? '')) ?: 'Non renseigne';
        $eso = trim((string) ($normalized['ESO'] ?? '')) ?: '—';

        foreach (self::MONTH_SLOTS as $slot => $letter) {
            $period = $this->cleanPeriod((string) ($normalized[$letter.'MOIS'] ?? ''));
            $montant = $this->floatValue($normalized[$letter.'MONTANT'] ?? 0);
            $pla = $this->intValue($normalized[$letter.'PLA'] ?? 0);

            if ('' !== $period && '' === $state->monthly[$slot]['period']) {
                $state->monthly[$slot]['period'] = $period;
            }

            $state->monthly[$slot]['montant'] += $montant;
            $state->monthly[$slot]['pla'] += $pla;
            $state->addGroupeMonth($groupe, $slot, $montant, $pla);

            if (0 === $slot) {
                $state->addGroupe($groupe, $montant, $pla);
                $state->addAgency($eso, $montant, $pla);
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    public function parseRows(array $rows): array
    {
        $state = new ImpayesAggregationState();

        foreach ($rows as $row) {
            $this->feedRow($row, $state);
        }

        return $this->stateToAccounts($state);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function stateToAccounts(ImpayesAggregationState $state): array
    {
        if ($state->isEmpty()) {
            return [];
        }

        return [['bidos_num' => '__aggregate__', 'eso' => '', 'groupe' => '', 'months' => $state->monthly]];
    }

    /**
     * @param list<string> $headers
     *
     * @return array<string, int>
     */
    private function buildColumnIndex(array $headers): array
    {
        $index = [];

        foreach ($headers as $i => $header) {
            $name = strtoupper(trim($header, " \t\n\r\"'"));

            if ('' !== $name) {
                $index[$name] = $i;
            }
        }

        return $index;
    }

    private function cleanPeriod(string $period): string
    {
        return trim($period, " '\"");
    }

    private function intValue(mixed $value): int
    {
        if (\is_int($value)) {
            return $value;
        }

        $normalized = str_replace([' ', ','], ['', '.'], (string) $value);

        return (int) round((float) $normalized);
    }

    private function floatValue(mixed $value): float
    {
        if (\is_float($value) || \is_int($value)) {
            return (float) $value;
        }

        $normalized = str_replace([' ', ','], ['', '.'], (string) $value);

        return (float) $normalized;
    }
}
