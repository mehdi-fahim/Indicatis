<?php

declare(strict_types=1);

namespace App\Reference;

use App\Security\Scope\DataScope;

interface ReferenceCatalogInterface
{
    /**
     * @return list<Agency>
     */
    public function agencies(): array;

    /**
     * @return list<Service>
     */
    public function services(): array;

    public function findAgency(string $code): ?Agency;

    public function findService(string $code): ?Service;

    /**
     * Agences visibles dans le perimetre donne.
     *
     * C'est cette methode, et non agencies(), qui doit alimenter les listes
     * deroulantes de filtres : l'interface ne propose alors jamais une valeur
     * que le serveur refusera ensuite.
     *
     * @return list<Agency>
     */
    public function agenciesWithin(DataScope $scope): array;

    /**
     * @return list<Service>
     */
    public function servicesWithin(DataScope $scope): array;
}
