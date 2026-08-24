<?php

declare(strict_types=1);

namespace App\Security\User;

/**
 * Service metier (MGGUT) rattache au tiers (TOTIE_COD) de l'utilisateur.
 */
final readonly class OracleServiceAssignment
{
    public function __construct(
        public string $code,
        public string $name,
    ) {
    }
}
