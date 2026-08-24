<?php

declare(strict_types=1);

namespace App\Admin;

/**
 * Resultat pagine d'une liste d'administration.
 *
 * @template T
 */
final readonly class AdminPage
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        public array $items,
        public int $page,
        public int $perPage,
        public int $totalItems,
    ) {
    }

    public function totalPages(): int
    {
        if ($this->totalItems <= 0) {
            return 1;
        }

        return (int) ceil($this->totalItems / $this->perPage);
    }

    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->totalPages();
    }

    public function firstItem(): int
    {
        if ($this->totalItems <= 0) {
            return 0;
        }

        return ($this->page - 1) * $this->perPage + 1;
    }

    public function lastItem(): int
    {
        if ($this->totalItems <= 0) {
            return 0;
        }

        return min($this->page * $this->perPage, $this->totalItems);
    }
}
