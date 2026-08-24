<?php

declare(strict_types=1);

namespace App\Tests\Admin;

use App\Admin\AdminPaginator;
use PHPUnit\Framework\TestCase;

final class AdminPaginatorTest extends TestCase
{
    public function testPaginateReturnsCorrectSlice(): void
    {
        $items = range(1, 30);
        $page = AdminPaginator::paginate($items, 2, 10);

        self::assertSame(11, $page->items[0]);
        self::assertSame(20, $page->items[9]);
        self::assertSame(30, $page->totalItems);
        self::assertSame(2, $page->page);
        self::assertSame(3, $page->totalPages());
        self::assertTrue($page->hasPrevious());
        self::assertTrue($page->hasNext());
    }

    public function testPaginateClampsPageWhenOutOfRange(): void
    {
        $page = AdminPaginator::paginate(['a', 'b'], 99, 10);

        self::assertSame(1, $page->page);
        self::assertSame(['a', 'b'], $page->items);
    }
}
