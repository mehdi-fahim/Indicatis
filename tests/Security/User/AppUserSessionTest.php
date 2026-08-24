<?php

declare(strict_types=1);

namespace App\Tests\Security\User;

use App\Security\User\AppUser;
use PHPUnit\Framework\TestCase;

/**
 * Verifie que l'utilisateur reste reconnu apres deserialisation de session,
 * meme sans hachage de mot de passe en memoire.
 */
final class AppUserSessionTest extends TestCase
{
    public function testSessionUserIsEqualToRefreshedUserDespiteMissingPassword(): void
    {
        $fromProvider = new AppUser(
            username: 'admin',
            passwordHash: '$2y$13$hash',
            roles: ['ROLE_ADMIN'],
            displayName: 'Administrateur',
            agencyCodes: [],
            serviceCodes: [],
        );

        $fromSession = unserialize(serialize($fromProvider));

        self::assertSame('', $fromSession->getPassword());
        self::assertTrue($fromSession->isEqualTo($fromProvider));
    }
}
