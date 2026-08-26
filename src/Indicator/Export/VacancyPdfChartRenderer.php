<?php

declare(strict_types=1);

namespace App\Indicator\Export;

/**
 * Genere des graphiques SVG pour l'export PDF (1 graphique = 1 page HTML).
 */
final class VacancyPdfChartRenderer
{
    private const WIDTH = 920;
    private const HEIGHT = 460;
    private const MARGIN = 56;
    private const LEGEND_TOP = 18;
    private const PLOT_TOP = 48;
    private const COLORS = ['#2b56c4', '#e07b00', '#0d7377', '#c07806', '#c8342f', '#c9a227', '#6b4fc7', '#17a2b8'];

    /**
     * @param array<string, mixed> $export
     *
     * @return list<array{tab: string, title: string, description: string, image: string}>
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
            $tabDescription = (string) ($tab['description'] ?? '');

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
                    'title' => $this->chartTitle((string) $name),
                    'description' => $tabDescription,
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
            'patrimoine_evolution' === $name => $this->dualLineChart($data),
            \in_array($name, ['split_monthly', 'monthly_split', 'patrimoine_compare'], true) => $this->groupedBars($data),
            \in_array($name, ['trend', 'trend_conjonct', 'trend_struct', 'demolition_trend', 'trend_financial'], true) => $this->lineChart($data, $name),
            \in_array($name, ['motifs', 'motifs_pie'], true) => $this->horizontalBars($data),
            \in_array($name, ['financial_global', 'financial_agency'], true) => $this->horizontalBars($data, true),
            default => $this->verticalBars($data),
        };
    }

    /**
     * @param array<string, mixed> $data
     */
    private function verticalBars(array $data): ?string
    {
        $labels = $data['labels'] ?? [];
        $values = $data['values'] ?? $data['vacancy_count'] ?? [];

        if ([] === $labels || [] === $values) {
            return null;
        }

        $plotW = self::WIDTH - self::MARGIN * 2;
        $plotH = self::HEIGHT - self::PLOT_TOP - 40;
        $max = max(1, ...array_map(static fn ($v): float => (float) $v, $values));
        $count = \count($labels);
        $gap = $plotW / max(1, $count);
        $barW = max(10, min(48, $gap * 0.62));
        $body = '';

        foreach ($labels as $i => $label) {
            $value = (float) ($values[$i] ?? 0);
            $h = ($value / $max) * ($plotH - 24);
            $x = self::MARGIN + $i * $gap + ($gap - $barW) / 2;
            $y = self::PLOT_TOP + ($plotH - $h);
            $color = self::COLORS[0];
            $body .= \sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="4" fill="%s"/>', $x, $y, $barW, $h, $color);
            $body .= $this->valueLabel($x + $barW / 2, $y - 4, $this->formatValue($value));
            $body .= \sprintf(
                '<text x="%.1f" y="%d" text-anchor="middle" font-size="10" fill="#667488">%s</text>',
                $x + $barW / 2,
                self::HEIGHT - 14,
                $this->escape($this->truncate((string) $label, 12)),
            );
        }

        return $this->wrapSvg($body.self::axis(self::MARGIN, self::PLOT_TOP + $plotH, self::WIDTH - self::MARGIN));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function groupedBars(array $data): ?string
    {
        $labels = $data['labels'] ?? [];

        if ([] === $labels) {
            return null;
        }

        $series = [];

        if (isset($data['conjoncturelle'])) {
            $series = [
                'Conjoncturelle' => ['color' => self::COLORS[2], 'values' => $data['conjoncturelle']],
                'Structurelle' => ['color' => self::COLORS[1], 'values' => $data['structurelle'] ?? []],
                'Demolition' => ['color' => self::COLORS[4], 'values' => $data['demolition'] ?? []],
            ];
        } elseif (isset($data['total'])) {
            $series = [
                'Patrimoine total' => ['color' => self::COLORS[0], 'values' => $data['total']],
                'Logements occupes' => ['color' => self::COLORS[1], 'values' => $data['occupes'] ?? []],
            ];
        } else {
            return $this->verticalBars($data);
        }

        $flat = [];
        foreach ($series as $item) {
            foreach ($item['values'] as $v) {
                $flat[] = (float) $v;
            }
        }

        $max = max(1, ...$flat);
        $plotW = self::WIDTH - self::MARGIN * 2;
        $plotH = self::HEIGHT - self::PLOT_TOP - 48;
        $count = \count($labels);
        $groupW = $plotW / max(1, $count);
        $seriesCount = \count($series);
        $barW = max(8, min(36, ($groupW / max(1, $seriesCount)) * 0.82));
        $body = $this->legend($series);
        $si = 0;

        foreach ($series as $item) {
            $color = $item['color'];
            $values = $item['values'];

            foreach ($labels as $i => $label) {
                $value = (float) ($values[$i] ?? 0);
                $h = ($value / $max) * ($plotH - 24);
                $x = self::MARGIN + $i * $groupW + $si * $barW + ($groupW - $seriesCount * $barW) / 2;
                $y = self::PLOT_TOP + ($plotH - $h);
                $body .= \sprintf('<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="3" fill="%s"/>', $x, $y, $barW, $h, $color);
                $body .= $this->valueLabel($x + $barW / 2, $y - 4, $this->formatValue($value), 8);

                if (0 === $si) {
                    $body .= \sprintf(
                        '<text x="%.1f" y="%d" text-anchor="middle" font-size="10" fill="#667488">%s</text>',
                        self::MARGIN + $i * $groupW + $groupW / 2,
                        self::HEIGHT - 14,
                        $this->escape($this->truncate((string) $label, 12)),
                    );
                }
            }

            ++$si;
        }

        return $this->wrapSvg($body.self::axis(self::MARGIN, self::PLOT_TOP + $plotH, self::WIDTH - self::MARGIN));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function dualLineChart(array $data): ?string
    {
        $labels = $data['labels'] ?? [];
        $occupes = $data['occupes'] ?? [];
        $vacants = $data['vacants'] ?? [];

        if ([] === $labels || [] === $occupes) {
            return null;
        }

        $plotW = self::WIDTH - self::MARGIN * 2 - 40;
        $plotH = self::HEIGHT - self::PLOT_TOP - 48;
        $count = max(1, \count($labels));
        $leftMin = min($occupes);
        $leftMax = max($occupes);
        $leftRange = max(1, $leftMax - $leftMin);
        $rightMin = min($vacants);
        $rightMax = max($vacants);
        $rightRange = max(1, $rightMax - $rightMin);

        $series = [
            ['label' => 'Logements occupes', 'color' => self::COLORS[1], 'values' => $occupes, 'axis' => 'left'],
            ['label' => 'Lots vacants', 'color' => self::COLORS[2], 'values' => $vacants, 'axis' => 'right'],
        ];

        $body = $this->legend([
            'Logements occupes' => ['color' => self::COLORS[1]],
            'Lots vacants' => ['color' => self::COLORS[2]],
        ]);
        $plotLeft = self::MARGIN + 20;
        $plotRight = self::WIDTH - self::MARGIN - 20;

        foreach ($series as $serie) {
            $points = [];
            $isLeft = 'left' === $serie['axis'];
            $min = $isLeft ? $leftMin : $rightMin;
            $range = $isLeft ? $leftRange : $rightRange;

            foreach ($labels as $i => $label) {
                $value = (float) ($serie['values'][$i] ?? 0);
                $x = $plotLeft + ($i / max(1, $count - 1)) * ($plotRight - $plotLeft);
                $y = self::PLOT_TOP + $plotH - (($value - $min) / $range) * ($plotH - 20);
                $points[] = \sprintf('%.1f,%.1f', $x, $y);
                $body .= \sprintf('<circle cx="%.1f" cy="%.1f" r="3.5" fill="%s"/>', $x, $y, $serie['color']);
                $body .= $this->valueLabel($x, $y - 8, $this->formatValue($value), 8);

                if ($isLeft && (0 === $i % max(1, (int) floor($count / 6)) || $i === $count - 1)) {
                    $body .= \sprintf(
                        '<text x="%.1f" y="%d" text-anchor="middle" font-size="10" fill="#667488">%s</text>',
                        $x,
                        self::HEIGHT - 14,
                        $this->escape($this->truncate((string) $label, 10)),
                    );
                }
            }

            $body .= \sprintf(
                '<polyline fill="none" stroke="%s" stroke-width="2.5" points="%s"/>',
                $serie['color'],
                implode(' ', $points),
            );
        }

        $body .= \sprintf('<text x="%d" y="%d" font-size="9" fill="%s">Occupes</text>', 8, self::PLOT_TOP + 12, self::COLORS[1]);
        $body .= \sprintf('<text x="%d" y="%d" text-anchor="end" font-size="9" fill="%s">Vacants</text>', self::WIDTH - 8, self::PLOT_TOP + 12, self::COLORS[2]);

        return $this->wrapSvg($body.self::axis($plotLeft, self::PLOT_TOP + $plotH, $plotRight));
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
            $datasets = [
                'Lots vacants' => ['color' => self::COLORS[0], 'values' => $data['vacancy_count']],
            ];
            if (isset($data['vacancy_rate'])) {
                $datasets['Taux vacance %'] = ['color' => self::COLORS[4], 'values' => $data['vacancy_rate']];
            }
        } else {
            $datasets['Serie'] = ['color' => self::COLORS[0], 'values' => $data['values'] ?? []];
        }

        $flat = [];
        foreach ($datasets as $item) {
            foreach ($item['values'] as $v) {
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
        $plotH = self::HEIGHT - self::PLOT_TOP - 48;
        $count = max(1, \count($labels));
        $body = $this->legend($datasets);
        $si = 0;

        foreach ($datasets as $item) {
            $points = [];

            foreach ($labels as $i => $label) {
                $value = (float) ($item['values'][$i] ?? 0);
                $x = self::MARGIN + ($i / max(1, $count - 1)) * $plotW;
                $y = self::PLOT_TOP + $plotH - (($value - $min) / $range) * ($plotH - 20);
                $points[] = \sprintf('%.1f,%.1f', $x, $y);
                $body .= \sprintf('<circle cx="%.1f" cy="%.1f" r="3" fill="%s"/>', $x, $y, $item['color']);

                if (0 === $si) {
                    $body .= $this->valueLabel($x, $y - 8, $this->formatValue($value), 8);
                    if (0 === $i % max(1, (int) floor($count / 6)) || $i === $count - 1) {
                        $body .= \sprintf(
                            '<text x="%.1f" y="%d" text-anchor="middle" font-size="10" fill="#667488">%s</text>',
                            $x,
                            self::HEIGHT - 14,
                            $this->escape($this->truncate((string) $label, 10)),
                        );
                    }
                }
            }

            $body .= \sprintf('<polyline fill="none" stroke="%s" stroke-width="2.5" points="%s"/>', $item['color'], implode(' ', $points));
            ++$si;
        }

        return $this->wrapSvg($body.self::axis(self::MARGIN, self::PLOT_TOP + $plotH, self::WIDTH - self::MARGIN));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function horizontalBars(array $data, bool $isFinancial = false): ?string
    {
        $labels = $data['labels'] ?? [];
        $values = $data['values'] ?? [];

        if ([] === $labels || [] === $values) {
            return null;
        }

        $max = max(1, ...array_map(static fn ($v): float => abs((float) $v), $values));
        $plotW = self::WIDTH - self::MARGIN * 2 - 100;
        $availableH = self::HEIGHT - self::PLOT_TOP - 24;
        $rowH = min(28, $availableH / max(1, \count($labels)));
        $body = '';

        foreach ($labels as $i => $label) {
            $value = (float) ($values[$i] ?? 0);
            $w = ($value / $max) * $plotW;
            $y = self::PLOT_TOP + $i * ($rowH + 6);
            $color = self::COLORS[$i % \count(self::COLORS)];
            $body .= \sprintf('<text x="%d" y="%.1f" font-size="10" fill="#667488">%s</text>', self::MARGIN, $y + $rowH * 0.72, $this->escape($this->truncate((string) $label, 14)));
            $body .= \sprintf('<rect x="%d" y="%.1f" width="%.1f" height="%.1f" rx="3" fill="%s"/>', self::MARGIN + 96, $y, $w, $rowH - 2, $color);
            $body .= \sprintf(
                '<text x="%.1f" y="%.1f" font-size="9" font-weight="bold" fill="#505d72">%s</text>',
                self::MARGIN + 100 + $w,
                $y + $rowH * 0.72,
                $this->escape($this->formatValue($value, $isFinancial)),
            );
        }

        return $this->wrapSvg($body);
    }

    /**
     * @param array<string, array{color?: string, values?: mixed, label?: string}>|array<string, array<string, mixed>> $series
     */
    private function legend(array $series): string
    {
        $html = '';
        $x = self::MARGIN;
        $i = 0;

        foreach ($series as $name => $item) {
            $color = $item['color'] ?? self::COLORS[$i % \count(self::COLORS)];
            $label = \is_string($name) ? $name : (string) ($item['label'] ?? '');
            $html .= \sprintf(
                '<rect x="%d" y="%d" width="12" height="12" rx="2" fill="%s"/><text x="%d" y="%d" font-size="10" fill="#505d72">%s</text>',
                $x,
                self::LEGEND_TOP,
                $color,
                $x + 16,
                self::LEGEND_TOP + 10,
                $this->escape($label),
            );
            $x += 160;
            ++$i;
        }

        return $html;
    }

    private function valueLabel(float $x, float $y, string $text, int $fontSize = 9): string
    {
        return \sprintf(
            '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="%d" font-weight="bold" fill="#505d72">%s</text>',
            $x,
            max(self::PLOT_TOP + 8, $y),
            $fontSize,
            $this->escape($text),
        );
    }

    private function wrapSvg(string $body): string
    {
        return \sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d"><rect width="100%%" height="100%%" fill="#ffffff"/>%s</svg>',
            self::WIDTH,
            self::HEIGHT,
            self::WIDTH,
            self::HEIGHT,
            $body,
        );
    }

    private static function axis(float $x1, float $y, float $x2): string
    {
        return \sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" stroke="#d8dee9" stroke-width="1"/>', $x1, $y, $x2, $y);
    }

    private function formatValue(float $value, bool $currency = false): string
    {
        if ($currency) {
            return number_format($value, 0, ',', ' ').' €';
        }

        if (abs($value) >= 1000) {
            return number_format($value, 0, ',', ' ');
        }

        return number_format($value, 1, ',', ' ');
    }

    private function chartTitle(string $name): string
    {
        $map = [
            'patrimoine_compare' => 'Patrimoine — comparaison',
            'patrimoine_evolution' => 'Evolution du patrimoine (occupes et vacants)',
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
