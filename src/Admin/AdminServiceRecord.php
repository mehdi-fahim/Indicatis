<?php

declare(strict_types=1);

namespace App\Admin;

final readonly class AdminServiceRecord
{
    public function __construct(
        public string $code,
        public string $name,
    ) {
    }
}
