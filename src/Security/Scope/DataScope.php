<?php

declare(strict_types=1);

namespace App\Security\Scope;

/**
 * Perimetre de donnees autorise pour l'utilisateur connecte.
 *
 * Cet objet est toujours calcule a partir de l'utilisateur en session, jamais
 * a partir de la requete HTTP. Il est immuable : une fois resolu, il ne peut
 * pas etre elargi, seulement restreint via restrictTo().
 */
final readonly class DataScope
{
    /**
     * @param list<string> $agencyCodes
     * @param list<string> $serviceCodes
     */
    private function __construct(
        public bool $unrestricted,
        public array $agencyCodes,
        public array $serviceCodes,
    ) {
    }

    /**
     * Perimetre global, reserve aux administrateurs.
     */
    public static function unrestricted(): self
    {
        return new self(true, [], []);
    }

    /**
     * @param list<string> $agencyCodes
     * @param list<string> $serviceCodes
     */
    public static function restrictedTo(array $agencyCodes, array $serviceCodes): self
    {
        return new self(false, self::normalize($agencyCodes), self::normalize($serviceCodes));
    }

    /**
     * Un utilisateur sans agence ni service ne voit aucune donnee. Ce cas est
     * distinct du perimetre global et ne doit jamais etre confondu avec lui :
     * une liste vide dans une clause IN ne filtre rien.
     */
    public function isEmpty(): bool
    {
        return !$this->unrestricted && [] === $this->agencyCodes && [] === $this->serviceCodes;
    }

    public function allowsAgency(string $code): bool
    {
        return $this->unrestricted || \in_array(strtoupper($code), $this->agencyCodes, true);
    }

    public function allowsService(string $code): bool
    {
        return $this->unrestricted || \in_array(strtoupper($code), $this->serviceCodes, true);
    }

    /**
     * Restreint le perimetre a un sous-ensemble demande, par exemple un filtre
     * d'agence choisi dans l'interface. Toute valeur hors perimetre est
     * signalee plutot que silencieusement ignoree, afin qu'une anomalie de
     * droits soit visible immediatement.
     *
     * @param list<string> $agencyCodes
     * @param list<string> $serviceCodes
     *
     * @throws OutOfScopeException
     */
    public function restrictTo(array $agencyCodes, array $serviceCodes): self
    {
        $agencies = self::normalize($agencyCodes);
        $services = self::normalize($serviceCodes);

        foreach ($agencies as $code) {
            if (!$this->allowsAgency($code)) {
                throw OutOfScopeException::agency($code);
            }
        }

        foreach ($services as $code) {
            if (!$this->allowsService($code)) {
                throw OutOfScopeException::service($code);
            }
        }

        return new self(
            false,
            [] !== $agencies ? $agencies : $this->agencyCodes,
            [] !== $services ? $services : $this->serviceCodes,
        );
    }

    /**
     * Empreinte stable, destinee aux cles de cache. Deux utilisateurs ayant le
     * meme perimetre partagent donc le meme cache, ce qui est souhaitable.
     */
    public function fingerprint(): string
    {
        return substr(hash('xxh128', json_encode([
            $this->unrestricted,
            $this->agencyCodes,
            $this->serviceCodes,
        ], \JSON_THROW_ON_ERROR)), 0, 16);
    }

    /**
     * Description lisible, pour les journaux et l'en-tete des exports PDF.
     */
    public function describe(): string
    {
        if ($this->unrestricted) {
            return 'Perimetre global';
        }

        if ($this->isEmpty()) {
            return 'Aucun perimetre';
        }

        return \sprintf(
            'Agences: %s | Services: %s',
            [] !== $this->agencyCodes ? implode(', ', $this->agencyCodes) : 'toutes',
            [] !== $this->serviceCodes ? implode(', ', $this->serviceCodes) : 'tous',
        );
    }

    /**
     * @param list<string> $codes
     *
     * @return list<string>
     */
    private static function normalize(array $codes): array
    {
        $normalized = [];

        foreach ($codes as $code) {
            $code = strtoupper(trim($code));

            if ('' !== $code) {
                $normalized[$code] = true;
            }
        }

        $keys = array_keys($normalized);
        sort($keys);

        return $keys;
    }
}
