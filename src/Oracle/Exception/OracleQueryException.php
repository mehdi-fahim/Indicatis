<?php

declare(strict_types=1);

namespace App\Oracle\Exception;

/**
 * Erreur survenue pendant l'execution d'une requete metier.
 *
 * L'utilisateur ne voit que getUserMessage() et la reference : le detail
 * technique (ORA, SQL, parametres) reste dans les journaux, relie par cette
 * meme reference.
 */
final class OracleQueryException extends \RuntimeException
{
    public function __construct(
        public readonly string $reference,
        string $technicalMessage,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($technicalMessage, 0, $previous);
    }

    public function getUserMessage(): string
    {
        return \sprintf(
            'Une erreur est survenue lors de la recuperation des donnees. '
            . 'Veuillez contacter l\'administrateur en precisant la reference %s.',
            $this->reference,
        );
    }
}
