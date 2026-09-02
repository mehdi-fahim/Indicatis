<?php

declare(strict_types=1);

namespace App\Security\Access;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Convertit les libelles agence (ACCESS_USER_INDICATIS.AGENCE) en codes R01_ESO Oracle.
 */
final readonly class AgencyMapper
{
    /**
     * @param array<string, list<string>> $agencyMap libelle => codes R01_ESO
     */
    public function __construct(
        #[Autowire('%app.access.agency_map%')]
        private array $agencyMap,
    ) {
    }

    /**
     * @return list<string>
     */
    public function toOracleCodes(?string $agencyLabel): array
    {
        $label = $this->normalizeLabel($agencyLabel);

        if ('' === $label || 'SIEGE' === $label) {
            return [];
        }

        if (!isset($this->agencyMap[$label])) {
            return [];
        }

        return $this->agencyMap[$label];
    }

    /**
     * @return list<string>
     */
    public function agencyChoices(): array
    {
        $choices = array_keys($this->agencyMap);
        sort($choices, SORT_NATURAL | SORT_FLAG_CASE);

        return $choices;
    }

    private function normalizeLabel(?string $agencyLabel): string
    {
        if (null === $agencyLabel) {
            return '';
        }

        $label = mb_strtoupper(trim($agencyLabel));

        return preg_replace('/\s+/', ' ', $label) ?? $label;
    }

}
