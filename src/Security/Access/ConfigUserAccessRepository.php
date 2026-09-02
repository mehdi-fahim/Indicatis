<?php

declare(strict_types=1);

namespace App\Security\Access;

use App\Admin\AccessFilter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Donnees d'acces factices pour les tests automatises.
 */
final class ConfigUserAccessRepository implements UserAccessRepositoryInterface
{
    /** @var array<string, array{agency: ?string, service: ?string, is_admin: bool, is_active: bool}> */
    private array $overrides = [];

    /**
     * @param list<array{
     *     code: string,
     *     agency?: string|null,
     *     service?: string|null,
     *     is_admin?: bool,
     *     is_active?: bool,
     *     last_name?: string,
     *     first_name?: string
     * }> $records
     */
    public function __construct(
        #[Autowire('%app.admin.demo_access%')]
        private readonly array $records,
    ) {
    }

    public function findByCode(string $code): ?UserAccessRecord
    {
        $code = strtoupper(trim($code));

        foreach ($this->records as $entry) {
            if (strtoupper(trim($entry['code'])) !== $code) {
                continue;
            }

            return $this->mapEntry($entry);
        }

        return null;
    }

    public function findAll(AccessFilter $filter): array
    {
        $results = [];

        foreach ($this->records as $entry) {
            $record = $this->mapEntry($entry);

            if (!$this->matchesFilter($record, $filter)) {
                continue;
            }

            $results[] = $record;
        }

        usort($results, static fn (UserAccessRecord $a, UserAccessRecord $b): int => $a->code <=> $b->code);

        return $results;
    }

    public function serviceChoices(): array
    {
        $choices = [];

        foreach ($this->records as $entry) {
            $service = trim((string) ($entry['service'] ?? ''));

            if ('' !== $service) {
                $choices[$service] = $service;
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
        $code = strtoupper(trim($code));

        $this->overrides[$code] = [
            'agency' => $agency,
            'service' => $service,
            'is_admin' => $isAdmin,
            'is_active' => $isActive,
        ];
    }

    /**
     * @param array<string, mixed> $entry
     */
    private function mapEntry(array $entry): UserAccessRecord
    {
        $code = strtoupper(trim($entry['code']));
        $override = $this->overrides[$code] ?? null;

        return new UserAccessRecord(
            code: $code,
            agency: $override['agency'] ?? $this->nullable($entry['agency'] ?? null),
            service: $override['service'] ?? $this->nullable($entry['service'] ?? null),
            isAdmin: $override['is_admin'] ?? (bool) ($entry['is_admin'] ?? false),
            isActive: $override['is_active'] ?? (bool) ($entry['is_active'] ?? true),
            lastName: trim((string) ($entry['last_name'] ?? '')),
            firstName: trim((string) ($entry['first_name'] ?? '')),
        );
    }

    private function matchesFilter(UserAccessRecord $record, AccessFilter $filter): bool
    {
        if (null !== $filter->getUserCode() && !str_starts_with($record->code, $filter->getUserCode())) {
            return false;
        }

        if (null !== $filter->getService()) {
            $service = $record->service ?? '';

            if (!str_contains(mb_strtoupper($service), mb_strtoupper($filter->getService()))) {
                return false;
            }
        }

        if (null !== $filter->getAgency()) {
            $agency = $record->agency ?? '';

            if (!str_contains(mb_strtoupper($agency), mb_strtoupper($filter->getAgency()))) {
                return false;
            }
        }

        if (null !== $filter->getActive() && $record->isActive !== $filter->getActive()) {
            return false;
        }

        if (null !== $filter->getAdmin() && $record->isAdmin !== $filter->getAdmin()) {
            return false;
        }

        return true;
    }

    private function nullable(mixed $value): ?string
    {
        if (null === $value) {
            return null;
        }

        $string = trim((string) $value);

        return '' !== $string ? $string : null;
    }
}
