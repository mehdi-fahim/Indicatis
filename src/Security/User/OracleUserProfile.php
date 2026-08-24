<?php

declare(strict_types=1);

namespace App\Security\User;

/**
 * Profil utilisateur lu depuis Oracle (tables MGUTI et MGGUT).
 */
final readonly class OracleUserProfile
{
    /**
     * @param list<OracleServiceAssignment> $services
     */
    public function __construct(
        public string $username,
        public string $firstName,
        public string $lastName,
        public string $groupCode,
        public string $tierCode,
        public string $state,
        public array $services,
    ) {
    }

    public function displayName(): string
    {
        $fullName = trim($this->firstName.' '.$this->lastName);

        return '' !== $fullName ? $fullName : $this->username;
    }

    /**
     * @return list<string>
     */
    public function agencyCodes(): array
    {
        $code = strtoupper(trim($this->tierCode));

        return '' !== $code ? [$code] : [];
    }

    /**
     * @return list<string>
     */
    public function serviceCodes(): array
    {
        $codes = [];

        foreach ($this->services as $service) {
            $code = strtoupper(trim($service->code));

            if ('' !== $code) {
                $codes[$code] = true;
            }
        }

        $result = array_keys($codes);
        sort($result);

        return $result;
    }

    /**
     * @return array<string, string> code => libelle
     */
    public function serviceLabels(): array
    {
        $labels = [];

        foreach ($this->services as $service) {
            $code = strtoupper(trim($service->code));

            if ('' === $code) {
                continue;
            }

            $labels[$code] = trim($service->name) ?: $code;
        }

        ksort($labels);

        return $labels;
    }
}
