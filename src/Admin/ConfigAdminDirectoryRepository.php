<?php

declare(strict_types=1);

namespace App\Admin;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Donnees d'administration factices pour les tests automatises.
 */
final readonly class ConfigAdminDirectoryRepository implements AdminDirectoryRepositoryInterface
{
    /**
     * @param list<array{
     *     code: string,
     *     last_name?: string,
     *     first_name?: string,
     *     group_code?: string,
     *     tier_code?: string,
     *     state?: string
     * }> $users
     * @param list<array{code: string, name?: string}> $services
     */
    public function __construct(
        #[Autowire('%app.admin.demo_users%')]
        private array $users,
        #[Autowire('%app.admin.demo_services%')]
        private array $services,
    ) {
    }

    public function findUsers(AdminFilter $filter): array
    {
        $records = [];

        foreach ($this->users as $entry) {
            $code = strtoupper(trim($entry['code']));
            $groupCode = strtoupper(trim($entry['group_code'] ?? ''));

            if (!$this->matchesUserFilter($code, $groupCode, $filter)) {
                continue;
            }

            $records[] = new AdminUserRecord(
                code: $code,
                lastName: trim($entry['last_name'] ?? ''),
                firstName: trim($entry['first_name'] ?? ''),
                groupCode: $groupCode,
                tierCode: trim($entry['tier_code'] ?? ''),
                state: trim($entry['state'] ?? 'A'),
            );
        }

        usort($records, static fn (AdminUserRecord $a, AdminUserRecord $b): int => $a->code <=> $b->code);

        return $records;
    }

    public function findServices(AdminFilter $filter): array
    {
        $records = [];

        foreach ($this->services as $entry) {
            $code = strtoupper(trim($entry['code']));

            if (null !== $filter->getServiceCode() && $code !== $filter->getServiceCode()) {
                continue;
            }

            $records[$code] = new AdminServiceRecord(
                code: $code,
                name: trim($entry['name'] ?? $code),
            );
        }

        $result = array_values($records);
        usort($result, static fn (AdminServiceRecord $a, AdminServiceRecord $b): int => $a->name <=> $b->name);

        return $result;
    }

    public function serviceChoices(): array
    {
        $choices = [];

        foreach ($this->services as $entry) {
            $code = strtoupper(trim($entry['code']));
            $label = trim($entry['name'] ?? '') ?: $code;
            $choices[$label] = $code;
        }

        ksort($choices, SORT_NATURAL | SORT_FLAG_CASE);

        return $choices;
    }

    private function matchesUserFilter(string $code, string $groupCode, AdminFilter $filter): bool
    {
        if (null !== $filter->getUserCode() && !str_starts_with($code, $filter->getUserCode())) {
            return false;
        }

        if (null !== $filter->getServiceCode() && $groupCode !== $filter->getServiceCode()) {
            return false;
        }

        return true;
    }
}
