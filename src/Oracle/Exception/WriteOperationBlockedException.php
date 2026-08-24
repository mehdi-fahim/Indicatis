<?php

declare(strict_types=1);

namespace App\Oracle\Exception;

/**
 * Levee lorsqu'une requete non autorisee est soumise a la base metier Oracle.
 *
 * Cette exception signale une erreur de programmation, pas une erreur
 * utilisateur : elle ne doit jamais etre rattrapee pour etre ignoree.
 */
final class WriteOperationBlockedException extends \RuntimeException
{
    private function __construct(
        string $message,
        public readonly string $sql,
    ) {
        parent::__construct($message);
    }

    public static function forbiddenKeyword(string $keyword, string $sql): self
    {
        return new self(
            \sprintf(
                'Requete refusee : le mot-cle interdit "%s" a ete detecte. '
                . 'La base metier Oracle est accessible en lecture seule.',
                $keyword,
            ),
            $sql,
        );
    }

    public static function notAReadStatement(string $leadingKeyword, string $sql): self
    {
        return new self(
            \sprintf(
                'Requete refusee : elle commence par "%s" alors que seuls SELECT et WITH '
                . 'sont autorises sur la base metier Oracle.',
                $leadingKeyword,
            ),
            $sql,
        );
    }

    public static function emptyStatement(): self
    {
        return new self('Requete refusee : aucune instruction SQL exploitable.', '');
    }

    public static function multipleStatements(string $sql): self
    {
        return new self(
            'Requete refusee : elle contient plusieurs instructions separees par un point-virgule.',
            $sql,
        );
    }

    public static function unterminatedLiteral(string $sql): self
    {
        return new self(
            'Requete refusee : un litteral ou un commentaire n\'est pas ferme, '
            . 'la requete ne peut pas etre analysee de facon fiable.',
            $sql,
        );
    }
}
