<?php

declare(strict_types=1);

namespace App\Security\PasswordHasher;

use Symfony\Component\PasswordHasher\Hasher\CheckPasswordLengthTrait;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

/**
 * Verifie le mot de passe contre la valeur retournee par motdepasse() dans Oracle.
 *
 * Ce n'est pas un hachage Symfony : la fonction Oracle calcule la valeur attendue
 * et l'application la compare sans jamais ecrire dans la base.
 */
final class OraclePasswordHasher implements PasswordHasherInterface
{
    use CheckPasswordLengthTrait;

    public function hash(string $plainPassword): string
    {
        throw new \LogicException('Le hachage local est desactive : les mots de passe sont geres par Oracle.');
    }

    public function verify(string $hashedPassword, string $plainPassword): bool
    {
        if ('' === $hashedPassword) {
            return false;
        }

        if ($this->isPasswordTooLong($plainPassword)) {
            return false;
        }

        return hash_equals($hashedPassword, strtoupper($plainPassword));
    }

    public function needsRehash(string $hashedPassword): bool
    {
        return false;
    }
}
