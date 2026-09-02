<?php

declare(strict_types=1);

namespace App\Security\Access;

/**
 * Derive roles et perimetre a partir d'une ligne ACCESS_USER_INDICATIS.
 */
final readonly class AccessScopeBuilder
{
    public function __construct(private AgencyMapper $agencyMapper)
    {
    }

    /**
     * @return array{
     *     roles: list<string>,
     *     agencyCodes: list<string>,
     *     serviceCodes: list<string>,
     *     serviceLabels: array<string, string>
     * }
     */
    public function build(UserAccessRecord $access): array
    {
        $roles = $access->isAdmin ? ['ROLE_ADMIN'] : ['ROLE_USER'];
        $agencyCodes = $access->isAdmin ? [] : $this->agencyMapper->toOracleCodes($access->agency);

        $serviceCodes = [];
        $serviceLabels = [];

        if (null !== $access->service && '' !== trim($access->service)) {
            $label = trim($access->service);
            $code = mb_strtoupper($label);
            $serviceCodes = [$code];
            $serviceLabels = [$code => $label];
        }

        return [
            'roles' => $roles,
            'agencyCodes' => $agencyCodes,
            'serviceCodes' => $serviceCodes,
            'serviceLabels' => $serviceLabels,
        ];
    }
}
