<?php

declare(strict_types=1);

namespace App\Admin;

use App\Oracle\Exception\OracleQueryException;
use App\Oracle\Query\OracleQueryRunner;
use App\Oracle\Query\QueryContext;
use App\Oracle\Sql\SqlLoader;

final readonly class OracleAdminDirectoryRepository implements AdminDirectoryRepositoryInterface
{
    public function __construct(
        private SqlLoader $sqlLoader,
        private OracleQueryRunner $queryRunner,
    ) {
    }

    public function findUsers(AdminFilter $filter): array
    {
        try {
            $rows = $this->queryRunner->fetchAllAssociative(
                $this->sqlLoader->load('admin/users_list.sql'),
                [
                    'user_filter' => $filter->userLikePattern(),
                    'service_filter' => $filter->serviceLikePattern(),
                ],
                [],
                QueryContext::technical('administration : liste utilisateurs'),
            );
        } catch (OracleQueryException) {
            return [];
        }

        $users = [];

        foreach ($rows as $row) {
            $normalized = $this->normalizeKeys($row);
            $code = trim((string) ($normalized['code_utilisateur'] ?? ''));

            if ('' === $code) {
                continue;
            }

            $users[] = new AdminUserRecord(
                code: strtoupper($code),
                lastName: trim((string) ($normalized['nom'] ?? '')),
                firstName: trim((string) ($normalized['prenom'] ?? '')),
                groupCode: strtoupper(trim((string) ($normalized['groupe'] ?? ''))),
                tierCode: trim((string) ($normalized['num_tiers'] ?? '')),
                state: trim((string) ($normalized['etat'] ?? '')),
            );
        }

        return $users;
    }

    public function findServices(AdminFilter $filter): array
    {
        try {
            $rows = $this->queryRunner->fetchAllAssociative(
                $this->sqlLoader->load('admin/services_list.sql'),
                [
                    'service_filter' => $filter->serviceLikePattern(),
                ],
                [],
                QueryContext::technical('administration : liste services'),
            );
        } catch (OracleQueryException) {
            return [];
        }

        $services = [];

        foreach ($rows as $row) {
            $normalized = $this->normalizeKeys($row);
            $code = trim((string) ($normalized['code_service'] ?? ''));

            if ('' === $code) {
                continue;
            }

            $code = strtoupper($code);
            $services[$code] = new AdminServiceRecord(
                code: $code,
                name: trim((string) ($normalized['nom_service'] ?? '')),
            );
        }

        $result = array_values($services);
        usort($result, static fn (AdminServiceRecord $a, AdminServiceRecord $b): int => $a->name <=> $b->name);

        return $result;
    }

    public function serviceChoices(): array
    {
        try {
            $rows = $this->queryRunner->fetchAllAssociative(
                $this->sqlLoader->load('admin/services_filter_options.sql'),
                [],
                [],
                QueryContext::technical('administration : referentiel services'),
            );
        } catch (OracleQueryException) {
            return [];
        }

        $choices = [];

        foreach ($rows as $row) {
            $normalized = $this->normalizeKeys($row);
            $code = strtoupper(trim((string) ($normalized['code'] ?? '')));

            if ('' === $code) {
                continue;
            }

            $label = trim((string) ($normalized['nom'] ?? ''));

            $choices[$label ?: $code] = $code;
        }

        ksort($choices, SORT_NATURAL | SORT_FLAG_CASE);

        return $choices;
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function normalizeKeys(array $row): array
    {
        $normalized = [];

        foreach ($row as $key => $value) {
            $normalized[strtolower((string) $key)] = $value;
        }

        return $normalized;
    }
}
