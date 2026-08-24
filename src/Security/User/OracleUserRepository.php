<?php

declare(strict_types=1);

namespace App\Security\User;

use App\Oracle\Exception\OracleQueryException;
use App\Oracle\Query\OracleQueryRunner;
use App\Oracle\Query\QueryContext;
use App\Oracle\Sql\SqlLoader;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

/**
 * Lecture des utilisateurs depuis Oracle, exclusivement en SELECT.
 */
final readonly class OracleUserRepository
{
    public function __construct(
        private SqlLoader $sqlLoader,
        private OracleQueryRunner $queryRunner,
    ) {
    }

    /**
     * Mot de passe attendu tel que calcule par la fonction Oracle motdepasse().
     *
     * @throws UserNotFoundException
     */
    public function findExpectedPassword(string $username): string
    {
        try {
            $row = $this->queryRunner->fetchAssociative(
                $this->sqlLoader->load('auth/login.sql'),
                ['user_id' => $username],
                [],
                QueryContext::technical('authentification : verification mot de passe'),
            );
        } catch (OracleQueryException $exception) {
            throw new UserNotFoundException(
                \sprintf('Utilisateur "%s" introuvable.', $username),
                0,
                $exception,
            );
        }

        if (null === $row) {
            throw new UserNotFoundException(\sprintf('Utilisateur "%s" introuvable.', $username));
        }

        $password = $this->readPasswordColumn($row);

        if ('' === $password) {
            throw new UserNotFoundException(\sprintf('Utilisateur "%s" sans mot de passe.', $username));
        }

        return $password;
    }

    /**
     * @throws UserNotFoundException
     */
    public function findActiveProfile(string $username): OracleUserProfile
    {
        try {
            $row = $this->queryRunner->fetchAssociative(
                $this->sqlLoader->load('auth/user_profile.sql'),
                ['user_id' => $username],
                [],
                QueryContext::technical('authentification : profil utilisateur'),
            );
        } catch (OracleQueryException $exception) {
            throw new UserNotFoundException(
                \sprintf('Utilisateur "%s" introuvable.', $username),
                0,
                $exception,
            );
        }

        if (null === $row) {
            throw new UserNotFoundException(
                \sprintf('Utilisateur "%s" introuvable ou inactif.', $username),
            );
        }

        $normalized = $this->normalizeKeys($row);
        $tierCode = trim((string) ($normalized['num_tiers'] ?? ''));

        return new OracleUserProfile(
            username: strtoupper(trim((string) ($normalized['code_utilisateur'] ?? ''))),
            firstName: (string) ($normalized['prenom'] ?? ''),
            lastName: (string) ($normalized['nom'] ?? ''),
            groupCode: (string) ($normalized['groupe'] ?? ''),
            tierCode: $tierCode,
            state: (string) ($normalized['etat'] ?? ''),
            services: $this->findServicesForTier($tierCode),
        );
    }

    /**
     * @return list<OracleServiceAssignment>
     */
    private function findServicesForTier(string $tierCode): array
    {
        $tierCode = trim($tierCode);

        if ('' === $tierCode) {
            return [];
        }

        try {
            $rows = $this->queryRunner->fetchAllAssociative(
                $this->sqlLoader->load('auth/user_services.sql'),
                ['totie_cod' => $tierCode],
                [],
                QueryContext::technical('authentification : services du tiers'),
            );
        } catch (OracleQueryException) {
            return [];
        }

        $services = [];

        foreach ($rows as $row) {
            $normalized = $this->normalizeKeys($row);
            $code = trim((string) ($normalized['mggut_cod'] ?? ''));

            if ('' === $code) {
                continue;
            }

            $services[$code] = new OracleServiceAssignment(
                code: $code,
                name: trim((string) ($normalized['mggut_nom'] ?? '')),
            );
        }

        return array_values($services);
    }

    /**
     * La colonne motdepasse() n'a pas d'alias explicite dans la requete fournie :
     * son nom varie selon le driver. On la repere par exclusion.
     *
     * @param array<string, mixed> $row
     */
    private function readPasswordColumn(array $row): string
    {
        $normalized = $this->normalizeKeys($row);

        foreach ($normalized as $key => $value) {
            if ('mguti_cod' !== $key && null !== $value && '' !== (string) $value) {
                return (string) $value;
            }
        }

        return '';
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function normalizeKeys(array $row): array
    {
        $normalized = [];

        foreach ($row as $key => $value) {
            $normalized[strtolower((string) $key)] = $value;
        }

        return $normalized;
    }
}
