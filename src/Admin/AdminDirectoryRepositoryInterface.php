<?php

declare(strict_types=1);

namespace App\Admin;

interface AdminDirectoryRepositoryInterface
{
    /**
     * @return list<AdminUserRecord>
     */
    public function findUsers(AdminFilter $filter): array;

    /**
     * @return list<AdminServiceRecord>
     */
    public function findServices(AdminFilter $filter): array;

    /**
     * @return array<string, string> code => libelle
     */
    public function serviceChoices(): array;
}
