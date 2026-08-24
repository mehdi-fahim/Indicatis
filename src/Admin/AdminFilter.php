<?php

declare(strict_types=1);

namespace App\Admin;

/**
 * Filtres communs aux ecrans d'administration utilisateurs / services.
 */
final class AdminFilter
{
    private ?string $userCode = null;

    private ?string $serviceCode = null;

    public function getUserCode(): ?string
    {
        return $this->userCode;
    }

    public function setUserCode(?string $userCode): void
    {
        $this->userCode = null !== $userCode ? strtoupper(trim($userCode)) : null;
        if ('' === $this->userCode) {
            $this->userCode = null;
        }
    }

    public function getServiceCode(): ?string
    {
        return $this->serviceCode;
    }

    public function setServiceCode(?string $serviceCode): void
    {
        $this->serviceCode = null !== $serviceCode ? strtoupper(trim($serviceCode)) : null;
        if ('' === $this->serviceCode) {
            $this->serviceCode = null;
        }
    }

    public function userLikePattern(): string
    {
        return null !== $this->userCode ? $this->userCode.'%' : '%';
    }

    public function serviceLikePattern(): string
    {
        return null !== $this->serviceCode ? $this->serviceCode : '%';
    }

    public function isActive(): bool
    {
        return null !== $this->userCode || null !== $this->serviceCode;
    }
}
