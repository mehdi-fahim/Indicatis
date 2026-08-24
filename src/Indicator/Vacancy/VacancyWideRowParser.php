<?php

declare(strict_types=1);

namespace App\Indicator\Vacancy;

/**
 * Parse les lignes au format export Oracle (1 lot, historique mensuel en colonnes).
 */
final class VacancyWideRowParser
{
    /**
     * @return list<array{
     *     esi: string,
     *     typo: string,
     *     nature: string,
     *     eso: string,
     *     months: list<array{
     *         period: string,
     *         nind: int,
     *         nvac: int,
     *         ndem: int,
     *         perte_vac: float,
     *         perte_ind: float,
     *         delvac: int,
     *         nbvac: int,
     *         motif: string
     *     }>
     * }>
     */
    public function parse(string $content): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($content)) ?: [];

        if ([] === $lines) {
            return [];
        }

        $headers = str_getcsv(array_shift($lines), ';', '"', '');
        $columnIndex = $this->buildColumnIndex($headers);
        $lots = [];

        foreach ($lines as $line) {
            if ('' === trim($line)) {
                continue;
            }

            $cells = str_getcsv($line, ';', '"', '');
            $esi = $this->cell($cells, $columnIndex, 'R01_ESI');

            if ('' === $esi) {
                continue;
            }

            $months = [];

            for ($slot = 0; $slot <= 11; ++$slot) {
                $prefix = 0 === $slot ? 'R01_' : 'R01_'.$slot;

                $months[] = [
                    'period' => $this->cleanPeriod($this->cell($cells, $columnIndex, $prefix.'DATEN')),
                    'nind' => $this->int($this->cell($cells, $columnIndex, $prefix.'NIND')),
                    'nvac' => $this->int($this->cell($cells, $columnIndex, $prefix.'NVAC')),
                    'ndem' => $this->int($this->cell($cells, $columnIndex, $prefix.'NDEM')),
                    'nblog' => $this->int($this->cell($cells, $columnIndex, $prefix.'NBLOG')),
                    'perte_vac' => $this->float($this->cell($cells, $columnIndex, $prefix.'PERTEVAC')),
                    'perte_ind' => $this->float($this->cell($cells, $columnIndex, $prefix.'PERTIND')),
                    'delvac' => $this->int($this->cell($cells, $columnIndex, $prefix.'DELVAC')),
                    'nbvac' => $this->int($this->cell($cells, $columnIndex, $prefix.'NBVAC')),
                    'motif' => trim($this->cell($cells, $columnIndex, $prefix.'MOTIF')),
                ];
            }

            $lots[] = [
                'esi' => $esi,
                'typo' => $this->cell($cells, $columnIndex, 'R01_TYPO'),
                'nature' => $this->cell($cells, $columnIndex, 'R01_NATURE'),
                'eso' => $this->cell($cells, $columnIndex, 'R01_ESO'),
                'months' => $months,
            ];
        }

        return $lots;
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    public function parseRows(array $rows): array
    {
        $lots = [];

        foreach ($rows as $row) {
            $normalized = [];

            foreach ($row as $key => $value) {
                $normalized[strtoupper((string) $key)] = $value;
            }

            $esi = trim((string) ($normalized['R01_ESI'] ?? ''));

            if ('' === $esi) {
                continue;
            }

            $months = [];

            for ($slot = 0; $slot <= 11; ++$slot) {
                $prefix = 0 === $slot ? 'R01_' : 'R01_'.$slot;

                $months[] = [
                    'period' => $this->cleanPeriod((string) ($normalized[$prefix.'DATEN'] ?? '')),
                    'nind' => $this->intValue($normalized[$prefix.'NIND'] ?? 0),
                    'nvac' => $this->intValue($normalized[$prefix.'NVAC'] ?? 0),
                    'ndem' => $this->intValue($normalized[$prefix.'NDEM'] ?? 0),
                    'nblog' => $this->intValue($normalized[$prefix.'NBLOG'] ?? 0),
                    'perte_vac' => $this->floatValue($normalized[$prefix.'PERTEVAC'] ?? 0),
                    'perte_ind' => $this->floatValue($normalized[$prefix.'PERTIND'] ?? 0),
                    'delvac' => $this->intValue($normalized[$prefix.'DELVAC'] ?? 0),
                    'nbvac' => $this->intValue($normalized[$prefix.'NBVAC'] ?? 0),
                    'motif' => trim((string) ($normalized[$prefix.'MOTIF'] ?? '')),
                ];
            }

            $lots[] = [
                'esi' => $esi,
                'typo' => trim((string) ($normalized['R01_TYPO'] ?? '')),
                'nature' => trim((string) ($normalized['R01_NATURE'] ?? '')),
                'eso' => trim((string) ($normalized['R01_ESO'] ?? '')),
                'months' => $months,
            ];
        }

        return $lots;
    }

    private function intValue(mixed $value): int
    {
        if (\is_int($value)) {
            return $value;
        }

        return $this->int((string) $value);
    }

    private function floatValue(mixed $value): float
    {
        if (\is_float($value) || \is_int($value)) {
            return (float) $value;
        }

        return $this->float((string) $value);
    }

    /**
     * @param list<string|null> $headers
     *
     * @return array<string, int>
     */
    private function buildColumnIndex(array $headers): array
    {
        $index = [];

        foreach ($headers as $i => $header) {
            $header = trim((string) $header);

            if ('' !== $header) {
                $index[strtoupper($header)] = $i;
            }
        }

        return $index;
    }

    /**
     * @param list<string>     $cells
     * @param array<string, int> $columnIndex
     */
    private function cell(array $cells, array $columnIndex, string $key): string
    {
        if (!isset($columnIndex[$key])) {
            return '';
        }

        return trim((string) ($cells[$columnIndex[$key]] ?? ''));
    }

    private function cleanPeriod(string $value): string
    {
        return trim($value, " \t'\"");
    }

    private function int(string $value): int
    {
        $value = trim(str_replace([' ', ','], ['', '.'], $value));

        return '' === $value ? 0 : (int) $value;
    }

    private function float(string $value): float
    {
        $value = trim(str_replace([' ', ','], ['', '.'], $value));

        return '' === $value ? 0.0 : (float) $value;
    }

    /**
     * Jours de vacance : DELVAC prioritaire, sinon NBVAC si valeur plausible (< 5000).
     */
    public static function resolveVacancyDays(int $delvac, int $nbvac): ?int
    {
        if ($delvac > 0 && $delvac < 5000) {
            return $delvac;
        }

        if ($nbvac > 0 && $nbvac < 5000) {
            return $nbvac;
        }

        return null;
    }
}
