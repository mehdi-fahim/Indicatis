<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Contrat porte par tout utilisateur susceptible de consulter des donnees metier.
 *
 * C'est le point de bascule de la source des utilisateurs : aujourd'hui un
 * AppUser issu de la configuration, demain une entite Doctrine. Tant que la
 * nouvelle implementation respecte ce contrat, ni les indicateurs, ni les
 * controles, ni les exports n'ont a changer.
 */
interface ScopedUserInterface extends UserInterface
{
    public function getDisplayName(): string;

    /**
     * Codes d'agence Oracle auxquels l'utilisateur a acces.
     *
     * @return list<string>
     */
    public function getAgencyCodes(): array;

    /**
     * Codes de service Oracle auxquels l'utilisateur a acces.
     *
     * @return list<string>
     */
    public function getServiceCodes(): array;
}
