<?php

declare(strict_types=1);

namespace App\Oracle\Query;

use App\Security\Scope\DataScope;

/**
 * Contexte obligatoire de toute requete Oracle.
 *
 * Le perimetre n'est pas un parametre optionnel : pour executer une requete
 * metier il faut l'avoir explicitement resolu. Les requetes purement
 * techniques passent par le constructeur nomme technical(), ce qui rend leur
 * absence de perimetre visible en revue de code et dans les journaux.
 */
final readonly class QueryContext
{
    public const TYPE_INDICATOR = 'indicator';
    public const TYPE_CONTROL = 'control';
    public const TYPE_TECHNICAL = 'technical';

    private function __construct(
        public string $type,
        public string $code,
        public string $label,
        public ?DataScope $scope,
    ) {
    }

    public static function forIndicator(string $code, string $label, DataScope $scope): self
    {
        return new self(self::TYPE_INDICATOR, $code, $label, $scope);
    }

    public static function forControl(string $code, string $label, DataScope $scope): self
    {
        return new self(self::TYPE_CONTROL, $code, $label, $scope);
    }

    /**
     * Requete ne retournant aucune donnee metier : test de connexion,
     * interrogation du dictionnaire, mesure de version.
     */
    public static function technical(string $label): self
    {
        return new self(self::TYPE_TECHNICAL, 'technical', $label, null);
    }

    /**
     * @return array<string, string>
     */
    public function toLogContext(): array
    {
        return [
            'type' => $this->type,
            'code' => $this->code,
            'label' => $this->label,
            'scope' => $this->scope?->describe() ?? 'sans perimetre (technique)',
        ];
    }
}
