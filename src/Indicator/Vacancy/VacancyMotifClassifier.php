<?php

declare(strict_types=1);

namespace App\Indicator\Vacancy;

/**
 * Distingue vacance conjoncturelle, structurelle et demolition (motif Oracle).
 */
final class VacancyMotifClassifier
{
    /** @var list<string> */
    private const STRUCTURAL_KEYWORDS = [
        'MISE EN VENTE',
        'PROBLEME TECHNIQUE',
        'TRANSFORMATION',
        'SINISTRE',
        'DEBARRAS',
        'SUITE EXPULSION',
        'SQUAT',
        'TRAVAUX',
        'CONTENTIEUX',
    ];

    /**
     * @return 'conjoncturelle'|'structurelle'|'demolition'
     */
    public function classify(string $motif): string
    {
        $normalized = mb_strtoupper(trim($motif));

        if ('' === $normalized || 'NON RENSEIGNE' === $normalized) {
            return 'conjoncturelle';
        }

        if (str_contains($normalized, 'DEMOL')) {
            return 'demolition';
        }

        foreach (self::STRUCTURAL_KEYWORDS as $keyword) {
            if (str_contains($normalized, $keyword)) {
                return 'structurelle';
            }
        }

        return 'conjoncturelle';
    }

    public function isStructural(string $motif): bool
    {
        $category = $this->classify($motif);

        return 'structurelle' === $category || 'demolition' === $category;
    }

    public function isDemolition(string $motif): bool
    {
        return 'demolition' === $this->classify($motif);
    }
}
