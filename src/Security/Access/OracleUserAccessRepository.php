<?php

declare(strict_types=1);

namespace App\Security\Access;

use App\Admin\AccessFilter;
use App\Oracle\Exception\OracleQueryException;
use App\Oracle\Query\OracleQueryRunner;
use App\Oracle\Query\QueryContext;
use App\Oracle\Sql\SqlLoader;

final readonly class OracleUserAccessRepository implements UserAccessRepositoryInterface
{
    public function __construct(
        private SqlLoader $sqlLoader,
        private OracleQueryRunner $queryRunner,
    ) {
    }

    public function findByCode(string $code): ?UserAccessRecord
    {
        try {
            $row = $this->queryRunner->fetchAssociative(
                $this->sqlLoader->load('access/user_access_find.sql'),
                ['user_id' => strtoupper(trim($code))],
                [],
                QueryContext::technical('acces Indicatis : lecture profil'),
            );
        } catch (OracleQueryException) {
            return null;
        }

        return null === $row ? null : $this->mapRow($row);
    }

    public function findAll(AccessFilter $filter): array
    {
        try {
            $rows = $this->queryRunner->fetchAllAssociative(
                $this->sqlLoader->load('access/user_access_list.sql'),
                [
                    'user_filter' => $filter->userLikePattern(),
                    'service_filter' => $filter->serviceLikePattern(),
                    'agency_filter' => $filter->agencyLikePattern(),
                    'active_filter' => $filter->activeFilterValue(),
                    'admin_filter' => $filter->adminFilterValue(),
                ],
                [],
                QueryContext::technical('administration : liste acces Indicatis'),
            );
        } catch (OracleQueryException) {
            return [];
        }

        $records = [];

        foreach ($rows as $row) {
            $records[] = $this->mapRow($row);
        }

        return $records;
    }

    public function serviceChoices(): array
    {
        try {
            $rows = $this->queryRunner->fetchAllAssociative(
                $this->sqlLoader->load('access/service_choices.sql'),
                [],
                [],
                QueryContext::technical('administration : referentiel services acces'),
            );
        } catch (OracleQueryException) {
            return [];
        }

        $choices = [];

        foreach ($rows as $row) {
            $normalized = $this->normalizeKeys($row);
            $label = trim((string) ($normalized['service'] ?? ''));

            if ('' !== $label) {
                $choices[$label] = $label;
            }
        }

        ksort($choices, SORT_NATURAL | SORT_FLAG_CASE);

        return $choices;
    }

    public function update(
        string $code,
        ?string $agency,
        ?string $service,
        bool $isAdmin,
        bool $isActive,
    ): void {
        $this->queryRunner->executeStatement(
            $this->sqlLoader->load('access/user_access_update.sql'),
            [
                'code_uti' => strtoupper(trim($code)),
                'agence' => $this->nullableString($agency),
                'service' => $this->nullableString($service),
                'is_admin' => $isAdmin ? 1 : 0,
                'is_active' => $isActive ? 1 : 0,
            ],
            [],
            QueryContext::technical('administration : mise a jour acces Indicatis'),
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapRow(array $row): UserAccessRecord
    {
        $normalized = $this->normalizeKeys($row);

        return new UserAccessRecord(
            code: strtoupper(trim((string) ($normalized['code_uti'] ?? ''))),
            agency: $this->nullableString($normalized['agence'] ?? null),
            service: $this->nullableString($normalized['service'] ?? null),
            isAdmin: $this->toBool($normalized['is_admin'] ?? 0),
            isActive: $this->toBool($normalized['is_active'] ?? 0),
            createdAt: $this->toDateTime($normalized['date_create'] ?? null),
            updatedAt: $this->toDateTime($normalized['date_maj'] ?? null),
            lastName: trim((string) ($normalized['nom'] ?? '')),
            firstName: trim((string) ($normalized['prenom'] ?? '')),
        );
    }

    private function nullableString(mixed $value): ?string
    {
        if (null === $value) {
            return null;
        }

        $string = trim((string) $value);

        return '' !== $string ? $string : null;
    }

    private function toBool(mixed $value): bool
    {
        if (\is_bool($value)) {
            return $value;
        }

        return (int) $value === 1;
    }

    private function toDateTime(mixed $value): ?\DateTimeImmutable
    {
        if (null === $value || '' === $value) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($value);
        }

        try {
            return new \DateTimeImmutable((string) $value);
        } catch (\Exception) {
            return null;
        }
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
