<?php

declare(strict_types=1);

namespace App\Admin;

/**
 * Filtres de l'ecran d'administration des acces Indicatis.
 */
final class AccessFilter
{
    private ?string $userCode = null;

    private ?string $service = null;

    private ?string $agency = null;

    /** null = tous, true = actifs seulement, false = inactifs seulement */
    private ?bool $active = null;

    /** null = tous, true = admins seulement, false = non-admins seulement */
    private ?bool $admin = null;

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

    public function getService(): ?string
    {
        return $this->service;
    }

    public function setService(?string $service): void
    {
        $this->service = null !== $service ? trim($service) : null;

        if ('' === $this->service) {
            $this->service = null;
        }
    }

    public function getAgency(): ?string
    {
        return $this->agency;
    }

    public function setAgency(?string $agency): void
    {
        $this->agency = null !== $agency ? trim($agency) : null;

        if ('' === $this->agency) {
            $this->agency = null;
        }
    }

    public function getActive(): ?bool
    {
        return $this->active;
    }

    public function setActive(?bool $active): void
    {
        $this->active = $active;
    }

    public function getAdmin(): ?bool
    {
        return $this->admin;
    }

    public function setAdmin(?bool $admin): void
    {
        $this->admin = $admin;
    }

    public function userLikePattern(): string
    {
        return null !== $this->userCode ? $this->userCode.'%' : '%';
    }

    public function serviceLikePattern(): string
    {
        return null !== $this->service ? '%'.$this->service.'%' : '%';
    }

    public function agencyLikePattern(): string
    {
        return null !== $this->agency ? '%'.$this->agency.'%' : '%';
    }

    public function activeFilterValue(): int
    {
        return match ($this->active) {
            true => 1,
            false => 0,
            default => -1,
        };
    }

    public function adminFilterValue(): int
    {
        return match ($this->admin) {
            true => 1,
            false => 0,
            default => -1,
        };
    }
}
