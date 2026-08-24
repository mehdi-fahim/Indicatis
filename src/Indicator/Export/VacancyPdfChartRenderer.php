<?php

declare(strict_types=1);

namespace App\Indicator\Export;

/**
 * Genere des graphiques SVG legers pour l'export PDF (sans dependance externe).
 */
final class VacancyPdfChartRenderer
{
    private const WIDTH = 680;
    private const HEIGHT = 220;
    private const MARGIN = 48;
    private const COLORS = ['#2b56c4', '#10906a', '#c07806', '#c8342f', '#c9a227', '#6b4fc7', '#e07b00', '#17a2b8'];

    /**
     * @param array<string, mixed> $export
     *
     * @return list<array{tab: string, title: string, image: string}>
     */
    public function renderAll(array $export): array
    {
        $images = [];
        $tabs = $export['tabs'] ?? [];

        foreach ($tabs as $tabId => $tab) {
            if (!\is_array($tab)) {
                continue;
            }

            $tabTitle = (string) ($tab['title'] ?? $tabId);

            foreach ($tab['charts'] ?? [] as $name => $data) {
                if (!\is_array($data)) {
                    continue;
                }

                $svg = $this->renderChart((string) $name, $data);

                if (null === $svg) {
                    continue;
                }

                $images[] = [
                    'tab' => $tabTitle,
                    'title' => $this->chartTitle($tabId, (string) $name),
                    'image' => 'data:image/svg+xml;base64,'.base64_encode($svg),
                ];
            }
        }

        return $images;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderChart(string $name, array $data): ?string
    {
        return match (true) {
            \in_array($name, ['split_monthly', 'monthly_split', 'patrimoine_compare'], true) => $this->groupedBars($data, $this->chartTitle('', $name)),
            \in_array($name, ['trend', 'patrimoine_evolution', 'trend_conjonct', 'trend_struct', 'demolition_trend', 'trend_financial'], true) => $this->lineChart($data, $name),
            \in_array($name, ['motifs', 'motifs_pie'], true) => $this->horizontalBars($data, $this->chartTitle('', $name)),
            \in_array($name, ['financial_global', 'financial_agency'], true) => $this->horizontalBars($data, $this->chartTitle('', $name), true),
            default => $this->verticalBars($data, $this->chartTitle('', $name)),
        };
    }

    /**
     * @param array<string, mixed> $data
     */
    private function verticalBars(array $data, string $title): ?string
    {
        $labels = $data['labels'] ?? [];
        $values = $data['values'] ?? $data['vacancy_count'] ?? [];

        if ([] === $labels || [] === $values) {
            return null;
        }

        $plotW = self::WIDTH - self::MARGIN * 2;
        $plotH = self::HEIGHT - self::MARGIN - 28;
        $max = max(1, ...array_map(static fn ($v): float => (float) $v, $values));
        $count = \count($labels);
        $barW = max(8, ($plotW / max(1, $count)) * 0.55);
        $gap = $plotW / max(1, $count);

        $bars = '';

        foreach ($labels as $i => $label) {
            $value = (float) ($values[$i] ?? 0);
            $h = ($value / $max) * ($plotH - 12);
            $x = self::MARGIN + $i * $gap + ($gap - $barW) / 2;
            $y = self::MARGIN + ($plotH - $h);
            $color = self::COLORS[$i % \count(self::COLORS)];
            $bars .= \sprintf(
                '<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="3" fill="%s"/>',
                $x,
                $y,
                $barW,
                $h,
                $color,
            );
            $bars .= \sprintf(
                '<text x="%.1f" y="%d" text-anchor="middle" font-size="9" fill="#667488">%s</text>',
                $x + $barW / 2,
                self::HEIGHT - 8,
                $this->escape($this->truncate((string) $label, 10)),
            );
        }

        return $this->wrapSvg($title, $bars.self::axis(self::MARGIN, self::MARGIN + $plotH, self::WIDTH - self::MARGIN));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function groupedBars(array $data, string $title): ?string
    {
        $labels = $data['labels'] ?? [];

        if ([] === $labels) {
            return null;
        }

        $series = [];

        if (isset($data['conjoncturelle'])) {
            $series['Conjonct.'] = $data['conjoncturelle'];
            $series['Struct.'] = $data['structurelle'] ?? [];
            $series['Demol.'] = $data['demolition'] ?? [];
        } elseif (isset($data['total'])) {
            $series['Total'] = $data['total'];
            $series['Occupes'] = $data['occupes'] ?? [];
        } else {
            return $this->verticalBars($data, $title);
        }

        $flat = [];

        foreach ($series as $values) {
            foreach ($values as $v) {
                $flat[] = (float) $v;
            }
        }

        $max = max(1, ...$flat);
        $plotW = self::WIDTH - self::MARGIN * 2;
        $plotH = self::HEIGHT - self::MARGIN - 36;
        $count = \count($labels);
        $groupW = $plotW / max(1, $count);
        $barW = max(6, ($groupW / max(1, \count($series))) * 0.75);
        $bars = '';
        $legend = '';
        $si = 0;

        foreach ($series as $seriesName => $values) {
            $color = self::COLORS[$si % \count(self::COLORS)];

            foreach ($labels as $i => $label) {
                $value = (float) ($values[$i] ?? 0);
                $h = ($value / $max) * ($plotH - 12);
                $x = self::MARGIN + $i * $groupW + $si * $barW + ($groupW - \count($series) * $barW) / 2;
                $y = self::MARGIN + ($plotH - $h);
                $bars .= \sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="2" fill="%s"/>', $x, $y, $barW, $h, $color);

                if (0 === $si) {
                    $bars .= \sprintf(
                        '<text x="%.1f" y="%d" text-anchor="middle" font-size="9" fill="#667488">%s</text>',
                        self::MARGIN + $i * $groupW + $groupW / 2,
                        self::HEIGHT - 8,
                        $this->escape($this->truncate((string) $label, 10)),
                    );
                }
            }

            $legend .= \sprintf(
                '<rect x="%d" y="%d" width="10" height="10" rx="2" fill="%s"/><text x="%d" y="%d" font-size="9" fill="#505d72">%s</text>',
                self::MARGIN + $si * 110,
                8,
                $color,
                self::MARGIN + $si * 110 + 14,
                17,
                $this->escape($seriesName),
            );
            ++$si;
        }

        return $this->wrapSvg($title, $legend.$bars.self::axis(self::MARGIN, self::MARGIN + $plotH, self::WIDTH - self::MARGIN));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function lineChart(array $data, string $name): ?string
    {
        $labels = $data['labels'] ?? [];

        if ([] === $labels) {
            return null;
        }

        $datasets = [];

        if (isset($data['vacancy_count'])) {
            $datasets['Vacants'] = $data['vacancy_count'];
            if (isset($data['vacancy_rate'])) {
                $datasets['Taux %'] = $data['vacancy_rate'];
            }
        } elseif (isset($data['total']) && 'patrimoine_evolution' === $name) {
            $datasets['Occupes'] = $data['occupes'] ?? [];
            $datasets['Vacants'] = $data['vacants'] ?? [];
        } elseif (isset($data['total'])) {
            $datasets['Total'] = $data['total'];
            $datasets['Occupes'] = $data['occupes'] ?? [];
            $datasets['Vacants'] = $data['vacants'] ?? [];
        } else {
            $datasets['Serie'] = $data['values'] ?? [];
        }

        $flat = [];

        foreach ($datasets as $values) {
            foreach ($values as $v) {
                $flat[] = (float) $v;
            }
        }

        if ([] === $flat) {
            return null;
        }

        $max = max(1, ...$flat);
        $min = min(0, ...$flat);
        $range = max(1, $max - $min);
        $plotW = self::WIDTH - self::MARGIN * 2;
        $plotH = self::HEIGHT - self::MARGIN - 28;
        $count = max(1, \count($labels));
        $paths = '';
        $legend = '';
        $si = 0;

        foreach ($datasets as $seriesName => $values) {
            $color = self::COLORS[$si % \count(self::COLORS)];
            $points = [];

            foreach ($labels as $i => $label) {
                $value = (float) ($values[$i] ?? 0);
                $x = self::MARGIN + ($i / max(1, $count - 1)) * $plotW;
                $y = self::MARGIN + $plotH - (($value - $min) / $range) * ($plotH - 12);
                $points[] = \sprintf('%.1f,%.1f', $x, $y);

                if (0 === $si && ($i % max(1, (int) floor($count / 6)) === 0 || $i === $count - 1)) {
                    $paths .= \sprintf(
                        '<text x="%.1f" y="%d" text-anchor="middle" font-size="9" fill="#667488">%s</text>',
                        $x,
                        self::HEIGHT - 8,
                        $this->escape($this->truncate((string) $label, 8)),
                    );
                }
            }

            if ([] !== $points) {
                $paths .= \sprintf('<polyline fill="none" stroke="%s" stroke-width="2.5" points="%s"/>', $color, implode(' ', $points));
            }

            $legend .= \sprintf(
                '<rect x="%d" y="%d" width="10" height="10" rx="2" fill="%s"/><text x="%d" y="%d" font-size="9" fill="#505d72">%s</text>',
                self::MARGIN + $si * 110,
                8,
                $color,
                self::MARGIN + $si * 110 + 14,
                17,
                $this->escape($seriesName),
            );
            ++$si;
        }

        return $this->wrapSvg($this->chartTitle('', $name), $legend.$paths.self::axis(self::MARGIN, self::MARGIN + $plotH, self::WIDTH - self::MARGIN));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function horizontalBars(array $data, string $title, bool $isFinancial = false): ?string
    {
        $labels = $data['labels'] ?? [];
        $values = $data['values'] ?? [];

        if ([] === $labels || [] === $values) {
            return null;
        }

        $max = max(1, ...array_map(static fn ($v): float => abs((float) $v), $values));
        $plotW = self::WIDTH - self::MARGIN * 2 - 80;
        $rowH = min(22, (self::HEIGHT - self::MARGIN - 20) / max(1, \count($labels)));
        $bars = '';

        foreach ($labels as $i => $label) {
            $value = (float) ($values[$i] ?? 0);
            $w = ($value / $max) * $plotW;
            $y = self::MARGIN + $i * ($rowH + 4);
            $color = self::COLORS[$i % \count(self::COLORS)];
            $bars .= \sprintf('<text x="%d" y="%.1f" font-size="9" fill="#667488">%s</text>', 8, $y + $rowH * 0.72, $this->escape($this->truncate((string) $label, 12)));
            $bars .= \sprintf('<rect x="%d" y="%.1f" width="%.1f" height="%.1f" rx="3" fill="%s"/>', 80, $y, $w, $rowH - 2, $color);

            if ($isFinancial) {
                $bars .= \sprintf('<text x="%.1f" y="%.1f" font-size="9" fill="#505d72">%s</text>', 84 + $w, $y + $rowH * 0.72, number_format($value, 0, ',', ' '));
            }
        }

        return $this->wrapSvg($title, $bars);
    }

    private function wrapSvg(string $title, string $body): string
    {
        return \sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d"><rect width="100%%" height="100%%" fill="#ffffff"/><text x="%d" y="22" font-size="11" font-weight="bold" fill="#24469f">%s</text>%s</svg>',
            self::WIDTH,
            self::HEIGHT,
            self::WIDTH,
            self::HEIGHT,
            self::MARGIN,
            $this->escape($title),
            $body,
        );
    }

    private static function axis(float $x1, float $y, float $x2): string
    {
        return \sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" stroke="#eef1f6" stroke-width="1"/>', $x1, $y, $x2, $y);
    }

    private function chartTitle(string $tabId, string $name): string
    {
        $map = [
            'patrimoine_compare' => 'Patrimoine — comparaison',
            'patrimoine_evolution' => 'Evolution du patrimoine',
            'split_monthly' => 'Repartition mensuelle vacance',
            'monthly_split' => 'Historique mensuel vacance',
            'typology_all' => 'Parc par typologie',
            'trend' => 'Evolution globale vacance',
            'duration_buckets' => 'Vacance conjonct. par duree',
            'trend_conjonct' => 'Evolution conjoncturelle',
            'motifs' => 'Motifs conjoncturels',
            'motifs_pie' => 'Repartition structurelle',
            'sector' => 'Par secteur (ESO)',
            'trend_struct' => 'Evolution structurelle',
            'demolition_trend' => 'Lots pour demolition',
            'financial_global' => 'Vacance financiere',
            'financial_agency' => 'Perte conjonct. par agence',
            'trend_financial' => 'Evolution perte conjoncturelle',
        ];

        return $map[$name] ?? ucfirst(str_replace('_', ' ', $name));
    }

    private function truncate(string $value, int $max): string
    {
        if (mb_strlen($value) <= $max) {
            return $value;
        }

        return mb_substr($value, 0, $max - 1).'…';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1);
    }
}
