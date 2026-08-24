<?php

declare(strict_types=1);

namespace App\Reference;

/**
 * Agence du referentiel.
 *
 * Le code est celui utilise par Oracle : aucune table de correspondance a
 * maintenir entre l'application et la base metier.
 */
final readonly class Agency
{
    public function __construct(
        public string $code,
        public string $label,
    ) {
    }
}
