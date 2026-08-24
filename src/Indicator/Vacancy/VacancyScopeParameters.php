<?php

declare(strict_types=1);

namespace App\Indicator\Vacancy;

use App\Security\Scope\DataScope;
use Doctrine\DBAL\ArrayParameterType;

/**
 * Parametres de perimetre pour les requetes vacance (R01_ESO = agence).
 */
final class VacancyScopeParameters
{
    /**
     * @return array{params: array<string, mixed>, types: array<string, mixed>}
     */
    public function bind(DataScope $scope): array
    {
        if ($scope->isEmpty()) {
            return [
                'params' => ['scope_unrestricted' => 0, 'scope_agencies' => ['__EMPTY__']],
                'types' => ['scope_agencies' => ArrayParameterType::STRING],
            ];
        }

        if ($scope->unrestricted) {
            return [
                'params' => ['scope_unrestricted' => 1, 'scope_agencies' => ['__ALL__']],
                'types' => ['scope_agencies' => ArrayParameterType::STRING],
            ];
        }

        $agencies = [] !== $scope->agencyCodes ? $scope->agencyCodes : ['__EMPTY__'];

        return [
            'params' => ['scope_unrestricted' => 0, 'scope_agencies' => $agencies],
            'types' => ['scope_agencies' => ArrayParameterType::STRING],
        ];
    }
}
