<?php

declare(strict_types=1);

namespace App\Oracle\ReadOnly;

use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware\AbstractConnectionMiddleware;
use Doctrine\DBAL\Driver\Result;
use Doctrine\DBAL\Driver\Statement;

/**
 * Connexion Oracle dont les trois points d'entree SQL sont controles.
 *
 * prepare(), query() et exec() sont les seules methodes par lesquelles une
 * instruction peut atteindre le serveur : les verrouiller toutes les trois
 * suffit a garantir qu'aucune ecriture ne passe.
 *
 * Le controle transactionnel reste ouvert : une transaction sans DML est un
 * no-op, et bloquer commit() casserait la plomberie interne de DBAL sans rien
 * proteger de plus.
 */
final class ReadOnlyConnection extends AbstractConnectionMiddleware
{
    public function __construct(
        Connection $wrappedConnection,
        private readonly SqlGuard $guard,
    ) {
        parent::__construct($wrappedConnection);
    }

    public function prepare(string $sql): Statement
    {
        $this->guard->assertIsReadOnly($sql);

        return parent::prepare($sql);
    }

    public function query(string $sql): Result
    {
        $this->guard->assertIsReadOnly($sql);

        return parent::query($sql);
    }

    public function exec(string $sql): int|string
    {
        $this->guard->assertIsReadOnly($sql);

        return parent::exec($sql);
    }
}
