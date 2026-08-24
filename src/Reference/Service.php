<?php

declare(strict_types=1);

namespace App\Reference;

/**
 * Service du referentiel. Le code est celui utilise par Oracle.
 */
final readonly class Service
{
    public function __construct(
        public string $code,
        public string $label,
    ) {
    }
}
