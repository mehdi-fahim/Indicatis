<?php

declare(strict_types=1);

namespace App\Security\Scope;

use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Levee lorsqu'une valeur demandee sort du perimetre de l'utilisateur.
 *
 * Elle herite d'AccessDeniedException afin que Symfony la traduise
 * automatiquement en reponse 403.
 */
final class OutOfScopeException extends AccessDeniedException
{
    public static function agency(string $code): self
    {
        return new self(\sprintf('Agence "%s" hors du perimetre autorise.', $code));
    }

    public static function service(string $code): self
    {
        return new self(\sprintf('Service "%s" hors du perimetre autorise.', $code));
    }
}
