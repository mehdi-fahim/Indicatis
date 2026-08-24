<?php

declare(strict_types=1);

namespace App\Admin;

final readonly class AdminUserRecord
{
    public function __construct(
        public string $code,
        public string $lastName,
        public string $firstName,
        public string $groupCode,
        public string $tierCode,
        public string $state,
    ) {
    }

    public function displayName(): string
    {
        $fullName = trim($this->firstName.' '.$this->lastName);

        return '' !== $fullName ? $fullName : $this->code;
    }
}
