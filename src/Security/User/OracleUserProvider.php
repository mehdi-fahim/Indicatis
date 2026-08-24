<?php

declare(strict_types=1);

namespace App\Security\User;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Authentification des utilisateurs via Oracle (table MGUTI).
 *
 * @implements UserProviderInterface<AppUser>
 */
final readonly class OracleUserProvider implements UserProviderInterface
{
    /**
     * @param array<string, list<string>> $roleMap     MGGUT_COD Oracle => roles Symfony
     * @param array<string, list<string>> $userRoleMap MGUTI_COD Oracle => roles Symfony
     * @param list<string>                $defaultRoles
     */
    public function __construct(
        private OracleUserRepository $repository,
        #[Autowire('%app.auth.role_map%')]
        private array $roleMap,
        #[Autowire('%app.auth.user_role_map%')]
        private array $userRoleMap,
        #[Autowire('%app.auth.default_roles%')]
        private array $defaultRoles,
    ) {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $username = strtoupper(trim($identifier));

        if ('' === $username) {
            throw new UserNotFoundException('Identifiant vide.');
        }

        $profile = $this->repository->findActiveProfile($username);
        $password = $this->repository->findExpectedPassword($username);

        return $this->buildUser($profile, $password);
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof AppUser) {
            throw new UnsupportedUserException(\sprintf('Type d\'utilisateur non gere : "%s".', $user::class));
        }

        $profile = $this->repository->findActiveProfile($user->getUserIdentifier());

        // Pas de mot de passe en session : recharge uniquement le profil.
        return $this->buildUser($profile, '');
    }

    public function supportsClass(string $class): bool
    {
        return AppUser::class === $class;
    }

    private function buildUser(OracleUserProfile $profile, string $password): AppUser
    {
        return new AppUser(
            username: $profile->username,
            passwordHash: $password,
            roles: $this->resolveRoles($profile->username, $profile->groupCode),
            displayName: $profile->displayName(),
            agencyCodes: $profile->agencyCodes(),
            serviceCodes: $profile->serviceCodes(),
            serviceLabels: $profile->serviceLabels(),
        );
    }

    /**
     * @return list<string>
     */
    private function resolveRoles(string $username, string $groupCode): array
    {
        $username = strtoupper(trim($username));

        if ('' !== $username && isset($this->userRoleMap[$username])) {
            return $this->userRoleMap[$username];
        }

        $groupCode = strtoupper(trim($groupCode));

        if ('' !== $groupCode && isset($this->roleMap[$groupCode])) {
            return $this->roleMap[$groupCode];
        }

        return $this->defaultRoles;
    }
}
