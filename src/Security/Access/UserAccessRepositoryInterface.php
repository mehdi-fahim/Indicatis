<?php

declare(strict_types=1);

namespace App\Security\Access;

use App\Admin\AccessFilter;

interface UserAccessRepositoryInterface
{
    public function findByCode(string $code): ?UserAccessRecord;

    /**
     * @return list<UserAccessRecord>
     */
    public function findAll(AccessFilter $filter): array;

    /**
     * @return array<string, string> libelle => libelle
     */
    public function serviceChoices(): array;

    public function update(
        string $code,
        ?string $agency,
        ?string $service,
        bool $isAdmin,
        bool $isActive,
    ): void;
}
