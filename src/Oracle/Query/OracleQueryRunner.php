<?php

declare(strict_types=1);

namespace App\Oracle\Query;

use App\Oracle\Exception\OracleQueryException;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Doctrine\DBAL\Result;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Point d'acces unique a la base metier Oracle.
 *
 * Toute lecture metier passe par ici, ce qui donne un seul endroit ou
 * chronometrer, journaliser, plafonner et convertir les erreurs. La connexion
 * Oracle n'est injectee nulle part ailleurs dans l'application.
 */
final class OracleQueryRunner
{
    private bool $callTimeoutApplied = false;

    public function __construct(
        #[Autowire(service: 'doctrine.dbal.oracle_connection')]
        private readonly Connection $connection,
        private readonly LoggerInterface $oracleLogger,
        #[Autowire('%env(int:ORACLE_CALL_TIMEOUT_MS)%')]
        private readonly int $callTimeoutMs,
    ) {
    }

    /**
     * @param array<string, mixed> $parameters
     * @param array<string, mixed> $types
     *
     * @return list<array<string, mixed>>
     *
     * @throws OracleQueryException
     */
    public function fetchAllAssociative(
        string $sql,
        array $parameters,
        array $types,
        QueryContext $context,
    ): array {
        return $this->run(
            $context,
            fn (): array => $this->execute($sql, $parameters, $types)->fetchAllAssociative(),
            $sql,
            $parameters,
        );
    }

    /**
     * @param array<string, mixed> $parameters
     * @param array<string, mixed> $types
     *
     * @return array<string, mixed>|null
     *
     * @throws OracleQueryException
     */
    public function fetchAssociative(
        string $sql,
        array $parameters,
        array $types,
        QueryContext $context,
    ): ?array {
        return $this->run(
            $context,
            function () use ($sql, $parameters, $types): ?array {
                $row = $this->execute($sql, $parameters, $types)->fetchAssociative();

                return false === $row ? null : $row;
            },
            $sql,
            $parameters,
        );
    }

    /**
     * Ecriture autorisee uniquement sur ACCESS_USER_INDICATIS (verrou SQL).
     *
     * @param array<string, mixed> $parameters
     * @param array<string, mixed> $types
     *
     * @throws OracleQueryException
     */
    public function executeStatement(
        string $sql,
        array $parameters,
        array $types,
        QueryContext $context,
    ): int {
        $startedAt = microtime(true);

        try {
            $this->applyCallTimeout();
            $affected = $this->connection->executeStatement($sql, $parameters, $types);
        } catch (DbalException $exception) {
            throw $this->fail($exception, $context, $sql, $parameters, $startedAt);
        }

        $this->logSuccess($context, $startedAt, $affected);

        return $affected;
    }

    /**
     * @param array<string, mixed> $parameters
     * @param array<string, mixed> $types
     *
     * @throws OracleQueryException
     */
    public function fetchOne(
        string $sql,
        array $parameters,
        array $types,
        QueryContext $context,
    ): mixed {
        return $this->run(
            $context,
            fn (): mixed => $this->execute($sql, $parameters, $types)->fetchOne(),
            $sql,
            $parameters,
        );
    }

    /**
     * Parcourt le resultat ligne a ligne, sans jamais le charger entierement
     * en memoire. C'est la methode a utiliser pour les exports volumineux.
     *
     * @param array<string, mixed> $parameters
     * @param array<string, mixed> $types
     *
     * @return \Generator<int, array<string, mixed>>
     *
     * @throws OracleQueryException
     */
    public function iterateAssociative(
        string $sql,
        array $parameters,
        array $types,
        QueryContext $context,
    ): \Generator {
        $startedAt = microtime(true);
        $rows = 0;

        try {
            $result = $this->execute($sql, $parameters, $types);

            foreach ($result->iterateAssociative() as $row) {
                ++$rows;

                yield $row;
            }
        } catch (DbalException $exception) {
            throw $this->fail($exception, $context, $sql, $parameters, $startedAt);
        }

        $this->logSuccess($context, $startedAt, $rows);
    }

    /**
     * @template T
     *
     * @param callable(): T        $callback
     * @param array<string, mixed> $parameters
     *
     * @return T
     *
     * @throws OracleQueryException
     */
    private function run(
        QueryContext $context,
        callable $callback,
        string $sql,
        array $parameters,
    ): mixed {
        $startedAt = microtime(true);

        try {
            $result = $callback();
        } catch (DbalException $exception) {
            throw $this->fail($exception, $context, $sql, $parameters, $startedAt);
        }

        $this->logSuccess($context, $startedAt, \is_array($result) ? \count($result) : 1);

        return $result;
    }

    /**
     * @param array<string, mixed> $parameters
     * @param array<string, mixed> $types
     */
    private function execute(string $sql, array $parameters, array $types): Result
    {
        $this->applyCallTimeout();

        return $this->connection->executeQuery($sql, $parameters, $types);
    }

    /**
     * Plafonne la duree d'un appel Oracle. Sans cela, une requete pathologique
     * immobiliserait un worker PHP jusqu'au timeout du serveur web.
     */
    private function applyCallTimeout(): void
    {
        if ($this->callTimeoutApplied || $this->callTimeoutMs <= 0) {
            return;
        }

        $this->callTimeoutApplied = true;

        if (!\function_exists('oci_set_call_timeout')) {
            return;
        }

        try {
            oci_set_call_timeout($this->connection->getNativeConnection(), $this->callTimeoutMs);
        } catch (\Throwable $exception) {
            // Le plafonnement est un durcissement, pas une dependance : une
            // version de client qui ne le supporte pas ne doit rien casser.
            $this->oracleLogger->notice('Plafonnement de la duree d\'appel Oracle indisponible', [
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function fail(
        DbalException $exception,
        QueryContext $context,
        string $sql,
        array $parameters,
        float $startedAt,
    ): OracleQueryException {
        $reference = strtoupper(bin2hex(random_bytes(4)));

        $this->oracleLogger->error('Echec d\'une requete Oracle', [
            ...$context->toLogContext(),
            'reference' => $reference,
            'duration_ms' => $this->elapsedMs($startedAt),
            'sql' => $sql,
            'parameters' => array_keys($parameters),
            'error' => $exception->getMessage(),
        ]);

        return new OracleQueryException(
            $reference,
            \sprintf('Requete Oracle "%s" en echec.', $context->label),
            $exception,
        );
    }

    private function logSuccess(QueryContext $context, float $startedAt, int $rows): void
    {
        $this->oracleLogger->info('Requete Oracle executee', [
            ...$context->toLogContext(),
            'duration_ms' => $this->elapsedMs($startedAt),
            'rows' => $rows,
        ]);
    }

    private function elapsedMs(float $startedAt): float
    {
        return round((microtime(true) - $startedAt) * 1000, 1);
    }
}
