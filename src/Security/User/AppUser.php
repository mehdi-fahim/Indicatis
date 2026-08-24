<?php

declare(strict_types=1);

namespace App\Security\User;

use App\Security\ScopedUserInterface;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final readonly class AppUser implements ScopedUserInterface, PasswordAuthenticatedUserInterface, EquatableInterface
{
    /**
     * @param list<string>              $roles
     * @param list<string>              $agencyCodes
     * @param list<string>              $serviceCodes
     * @param array<string, string>     $serviceLabels code => libelle affiche
     */
    public function __construct(
        private string $username,
        private string $passwordHash,
        private array $roles,
        private string $displayName,
        private array $agencyCodes,
        private array $serviceCodes,
        private array $serviceLabels = [],
    ) {
    }

    public function getUserIdentifier(): string
    {
        return $this->username;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return \in_array('ROLE_USER', $this->roles, true)
            ? $this->roles
            : [...$this->roles, 'ROLE_USER'];
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    public function getDisplayName(): string
    {
        return $this->displayName;
    }

    /**
     * @return list<string>
     */
    public function getAgencyCodes(): array
    {
        return $this->agencyCodes;
    }

    /**
     * @return list<string>
     */
    public function getServiceCodes(): array
    {
        return $this->serviceCodes;
    }

    /**
     * @return array<string, string>
     */
    public function getServiceLabels(): array
    {
        return $this->serviceLabels;
    }

    /**
     * Libelles des services pour l'affichage (noms MGGUT_NOM si disponibles).
     *
     * @return list<string>
     */
    public function getServiceDisplayNames(): array
    {
        if ([] === $this->serviceLabels) {
            return $this->serviceCodes;
        }

        return array_values(array_map(
            fn (string $code): string => $this->serviceLabels[$code] ?? $code,
            $this->serviceCodes,
        ));
    }

    /**
     * Compare l'utilisateur session (sans mot de passe) avec l'utilisateur
     * recharge depuis la configuration (avec hachage).
     *
     * Sans cette methode, Symfony considere que l'utilisateur a change a chaque
     * requete et deconnecte immediatement apres la connexion.
     */
    public function isEqualTo(UserInterface $user): bool
    {
        if (!$user instanceof self) {
            return false;
        }

        return $this->username === $user->username
            && $this->roles === $user->roles
            && $this->displayName === $user->displayName
            && $this->agencyCodes === $user->agencyCodes
            && $this->serviceCodes === $user->serviceCodes
            && $this->serviceLabels === $user->serviceLabels;
    }

    /**
     * Empeche l'ecriture du hachage du mot de passe en session.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        return [
            'username' => $this->username,
            'roles' => $this->roles,
            'displayName' => $this->displayName,
            'agencyCodes' => $this->agencyCodes,
            'serviceCodes' => $this->serviceCodes,
            'serviceLabels' => $this->serviceLabels,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function __unserialize(array $data): void
    {
        $this->username = $data['username'];
        $this->passwordHash = '';
        $this->roles = $data['roles'];
        $this->displayName = $data['displayName'];
        $this->agencyCodes = $data['agencyCodes'];
        $this->serviceCodes = $data['serviceCodes'];
        $this->serviceLabels = $data['serviceLabels'] ?? [];
    }
}
