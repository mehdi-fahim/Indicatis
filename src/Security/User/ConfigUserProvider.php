<?php

declare(strict_types=1);

namespace App\Security\User;

use App\Security\Access\AccessScopeBuilder;
use App\Security\Access\UserAccessRepositoryInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Fournisseur d'utilisateurs pour l'environnement de test.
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
        private UserAccessRepositoryInterface $accessRepository,
        private AccessScopeBuilder $accessScopeBuilder,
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

        $access = $this->accessRepository->findByCode($identifier);

        if (null === $access || !$access->isActive) {
            throw new UserNotFoundException(
                'Ce compte n\'est pas autorise sur Indicatis ou est desactive.',
            );
        }

        $scope = $this->accessScopeBuilder->build($access);

        return new AppUser(
            username: $identifier,
            passwordHash: $hash,
            roles: $scope['roles'],
            displayName: $definition['display_name'] ?? $access->displayName(),
            agencyCodes: $scope['agencyCodes'],
            serviceCodes: $scope['serviceCodes'],
            serviceLabels: $scope['serviceLabels'],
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

        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return AppUser::class === $class;
    }
}
