<?php

declare(strict_types=1);

namespace App\Oracle\ReadOnly;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsMiddleware;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;

/**
 * Attache le verrou de lecture seule a la seule connexion "oracle".
 *
 * La priorite elevee place le middleware au plus pres du driver : toute
 * requete est donc controlee avant d'atteindre Oracle, y compris celles
 * emises par l'introspection de schema ou le profileur.
 */
#[AsMiddleware(connections: ['oracle'], priority: 1000)]
final readonly class ReadOnlyDriverMiddleware implements Middleware
{
    public function __construct(private SqlGuard $guard)
    {
    }

    public function wrap(Driver $driver): Driver
    {
        return new ReadOnlyDriver($driver, $this->guard);
    }
}
