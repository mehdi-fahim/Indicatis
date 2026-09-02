<?php

declare(strict_types=1);

namespace App\Security\User;

use App\Security\Access\AccessScopeBuilder;
use App\Security\Access\UserAccessRepositoryInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Authentification Oracle (MGUTI) + autorisation via ACCESS_USER_INDICATIS.
 *
 * @implements UserProviderInterface<AppUser>
 */
final readonly class OracleUserProvider implements UserProviderInterface
{
    public function __construct(
        private OracleUserRepository $repository,
        private UserAccessRepositoryInterface $accessRepository,
        private AccessScopeBuilder $accessScopeBuilder,
    ) {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $username = strtoupper(trim($identifier));

        if ('' === $username) {
            throw new UserNotFoundException('Identifiant vide.');
        }

        $access = $this->accessRepository->findByCode($username);

        if (null === $access || !$access->isActive) {
            throw new UserNotFoundException(
                'Ce compte n\'est pas autorise sur Indicatis ou est desactive.',
            );
        }

        $profile = $this->repository->findActiveProfile($username);
        $password = $this->repository->findExpectedPassword($username);
        $scope = $this->accessScopeBuilder->build($access);

        return new AppUser(
            username: $profile->username,
            passwordHash: $password,
            roles: $scope['roles'],
            displayName: $profile->displayName(),
            agencyCodes: $scope['agencyCodes'],
            serviceCodes: $scope['serviceCodes'],
            serviceLabels: $scope['serviceLabels'],
        );
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof AppUser) {
            throw new UnsupportedUserException(\sprintf('Type d\'utilisateur non gere : "%s".', $user::class));
        }

        $access = $this->accessRepository->findByCode($user->getUserIdentifier());

        if (null === $access || !$access->isActive) {
            throw new UserNotFoundException(
                'Ce compte n\'est pas autorise sur Indicatis ou est desactive.',
            );
        }

        $profile = $this->repository->findActiveProfile($user->getUserIdentifier());
        $scope = $this->accessScopeBuilder->build($access);

        return new AppUser(
            username: $profile->username,
            passwordHash: '',
            roles: $scope['roles'],
            displayName: $profile->displayName(),
            agencyCodes: $scope['agencyCodes'],
            serviceCodes: $scope['serviceCodes'],
            serviceLabels: $scope['serviceLabels'],
        );
    }

    public function supportsClass(string $class): bool
    {
        return AppUser::class === $class;
    }
}
