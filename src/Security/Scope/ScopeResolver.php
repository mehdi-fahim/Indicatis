<?php

declare(strict_types=1);

namespace App\Security\Scope;

use App\Security\ScopedUserInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Determine le perimetre de donnees a partir du seul utilisateur authentifie.
 *
 * Aucune methode de cette classe ne lit la requete HTTP : c'est ce qui garantit
 * qu'un parametre du navigateur ne peut pas elargir le perimetre.
 */
final readonly class ScopeResolver
{
    public const ROLE_UNRESTRICTED = 'ROLE_ADMIN';

    public function __construct(private Security $security)
    {
    }

    /**
     * @throws AccessDeniedException si aucun utilisateur exploitable n'est authentifie
     */
    public function resolve(): DataScope
    {
        $user = $this->currentUser();

        if ($this->security->isGranted(self::ROLE_UNRESTRICTED)) {
            return DataScope::unrestricted();
        }

        return DataScope::restrictedTo($user->getAgencyCodes(), $user->getServiceCodes());
    }

    /**
     * @throws AccessDeniedException
     */
    public function currentUser(): ScopedUserInterface
    {
        $user = $this->security->getUser();

        if (!$user instanceof ScopedUserInterface) {
            throw new AccessDeniedException(
                'Aucun utilisateur authentifie ne porte de perimetre de donnees.',
            );
        }

        return $user;
    }
}
