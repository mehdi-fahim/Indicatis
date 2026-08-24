<?php

declare(strict_types=1);

namespace App\Security\User;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Fournisseur d'utilisateurs adosse a la configuration.
 *
 * Solution provisoire, le temps de choisir le SGBD applicatif. Elle sera
 * remplacee par un fournisseur Doctrine sans impact sur le reste du code,
 * puisque tout consomme ScopedUserInterface et non cette classe.
 *
 * @implements UserProviderInterface<AppUser>
 */
final readonly class ConfigUserProvider implements UserProviderInterface
{
    /**
     * @param array<string, array{
     *     password_hash?: string,
     *     display_name?: string,
     *     roles?: list<string>,
     *     agencies?: list<string>,
     *     services?: list<string>
     * }> $users
     */
    public function __construct(
        #[Autowire('%app.users%')]
        private array $users,
    ) {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $identifier = strtoupper(trim($identifier));
        $definition = $this->findDefinition($identifier);

        if (null === $definition) {
            throw new UserNotFoundException(\sprintf('Utilisateur "%s" inconnu.', $identifier));
        }

        $hash = $definition['password_hash'] ?? '';

        if ('' === $hash) {
            throw new UserNotFoundException(\sprintf(
                'Utilisateur "%s" sans mot de passe configure : renseigner ADMIN_PASSWORD_HASH dans .env.local.',
                $identifier,
            ));
        }

        return new AppUser(
            username: $identifier,
            passwordHash: $hash,
            roles: $definition['roles'] ?? ['ROLE_USER'],
            displayName: $definition['display_name'] ?? $identifier,
            agencyCodes: array_values(array_map(strtoupper(...), $definition['agencies'] ?? [])),
            serviceCodes: array_values(array_map(strtoupper(...), $definition['services'] ?? [])),
        );
    }

    /**
     * @return array{
     *     password_hash?: string,
     *     display_name?: string,
     *     roles?: list<string>,
     *     agencies?: list<string>,
     *     services?: list<string>
     * }|null
     */
    private function findDefinition(string $identifier): ?array
    {
        if (isset($this->users[$identifier])) {
            return $this->users[$identifier];
        }

        foreach ($this->users as $key => $definition) {
            if (strtoupper($key) === $identifier) {
                return $definition;
            }
        }

        return null;
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof AppUser) {
            throw new UnsupportedUserException(\sprintf('Type d\'utilisateur non gere : "%s".', $user::class));
        }

        // Rechargement depuis la configuration a chaque requete : une
        // modification du perimetre est ainsi prise en compte immediatement,
        // sans attendre une reconnexion.
        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return AppUser::class === $class;
    }
}
