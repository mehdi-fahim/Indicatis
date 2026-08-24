<?php

declare(strict_types=1);

namespace App\Oracle\Sql;

final class SqlFileNotFoundException extends \RuntimeException
{
    public static function notFound(string $reference, string $sqlDir): self
    {
        return new self(\sprintf('Requete SQL "%s" introuvable dans "%s".', $reference, $sqlDir));
    }

    public static function unreadable(string $reference, string $path): self
    {
        return new self(\sprintf('Requete SQL "%s" illisible (%s).', $reference, $path));
    }

    public static function missingRoot(string $sqlDir): self
    {
        return new self(\sprintf('Le repertoire des requetes SQL "%s" est introuvable.', $sqlDir));
    }

    public static function outsideRoot(string $reference): self
    {
        return new self(\sprintf('Reference SQL "%s" refusee : elle sort du repertoire sql/.', $reference));
    }
}
