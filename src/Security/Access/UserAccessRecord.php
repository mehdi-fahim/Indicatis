<?php

declare(strict_types=1);

namespace App\Security\Access;

final class UserAccessRecord
{
    public function __construct(
        public string $code,
        public ?string $agency,
        public ?string $service,
        public bool $isAdmin,
        public bool $isActive,
        public ?\DateTimeImmutable $createdAt = null,
        public ?\DateTimeImmutable $updatedAt = null,
        public string $lastName = '',
        public string $firstName = '',
    ) {
    }

    public function displayName(): string
    {
        $fullName = trim($this->firstName.' '.$this->lastName);

        return '' !== $fullName ? $fullName : $this->code;
    }
}
