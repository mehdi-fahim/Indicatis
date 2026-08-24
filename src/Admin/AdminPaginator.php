<?php

declare(strict_types=1);

namespace App\Admin;

final class AdminPaginator
{
    /**
     * @template T
     *
     * @param list<T> $items
     *
     * @return AdminPage<T>
     */
    public static function paginate(array $items, int $page, int $perPage): AdminPage
    {
        $perPage = max(1, $perPage);
        $page = max(1, $page);
        $totalItems = \count($items);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));

        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $offset = ($page - 1) * $perPage;

        return new AdminPage(
            items: \array_slice($items, $offset, $perPage),
            page: $page,
            perPage: $perPage,
            totalItems: $totalItems,
        );
    }
}
